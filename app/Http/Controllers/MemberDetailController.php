<?php

namespace App\Http\Controllers;

use App\Exports\MemberDetailItemExport;
use App\Models\FrontEnd\MemberInfo;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MemberDetailController extends Controller
{
    public function index(Request $request, MemberInfo $memberInfo): Response
    {
        $validated = $request->validate([
            'member' => ['nullable', 'string', 'max:32'],
        ]);
        $memberCode = mb_strtoupper(trim($validated['member'] ?? ''));
        $connectionName = DB::getDefaultConnection();
        $member = $memberCode === ''
            ? null
            : $memberInfo->findByCode($memberCode, $connectionName);
        $message = $memberCode !== '' && $member === null
            ? 'Data member tidak ditemukan pada database yang dipilih.'
            : null;
        $visits = $member === null
            ? collect()
            : $memberInfo->recentVisits($memberCode, $connectionName)
                ->map(function (stdClass $visit): array {
                    return [
                        ...(array) $visit,
                        'photo_url' => $this->visitPhotoUrl($visit->photo, $visit->visited_at),
                    ];
                });

        return Inertia::render('Info/Member', [
            'memberSearch' => $memberCode,
            'member' => $member,
            'purchaseHistory' => $member === null
                ? []
                : $memberInfo->recentPurchases($memberCode, $connectionName),
            'visits' => $visits,
            'message' => $message,
        ]);
    }

    public function suggestions(Request $request, MemberInfo $memberInfo): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        return response()->json([
            'suggestions' => $memberInfo->searchMembers(
                trim($validated['search']),
                DB::getDefaultConnection(),
            )->values(),
        ]);
    }

    public function popup(Request $request, string $panel, MemberInfo $memberInfo): JsonResponse
    {
        $validated = $request->validate([
            'member' => ['required', 'string', 'max:32'],
        ]);
        $memberCode = mb_strtoupper(trim($validated['member']));
        $connectionName = DB::getDefaultConnection();
        abort_unless($memberInfo->hasMember($memberCode, $connectionName), 404);

        $data = match ($panel) {
            'receipts' => [
                'receipts' => $memberInfo->receipts($memberCode, $connectionName),
            ],
            'points' => [
                'summary' => $memberInfo->pointSummary($memberCode, $connectionName),
                'transactions' => $memberInfo->pointTransactions($memberCode, $connectionName),
            ],
            'sales' => [
                'sales' => $memberInfo->monthlySales($memberCode, $connectionName),
            ],
        };

        return response()->json($data);
    }

    public function export(Request $request, MemberInfo $memberInfo): BinaryFileResponse
    {
        $validated = $request->validate([
            'member' => ['required', 'string', 'max:32'],
        ]);
        $memberCode = mb_strtoupper(trim($validated['member']));
        $connectionName = DB::getDefaultConnection();
        abort_unless($memberInfo->hasMember($memberCode, $connectionName), 404);

        return $this->downloadMemberItems($memberCode, $connectionName);
    }

    public function exportReceipt(Request $request, MemberInfo $memberInfo): BinaryFileResponse
    {
        $validated = $request->validate([
            'member' => ['required', 'string', 'max:32'],
            'transaction' => ['required', 'string', 'max:80'],
        ]);
        $memberCode = mb_strtoupper(trim($validated['member']));
        $transactionCode = trim($validated['transaction']);
        $connectionName = DB::getDefaultConnection();
        abort_unless($memberInfo->hasMember($memberCode, $connectionName), 404);
        abort_unless($memberInfo->hasReceipt($memberCode, $transactionCode, $connectionName), 404);

        return $this->downloadMemberItems($memberCode, $connectionName, $transactionCode);
    }

    private function downloadMemberItems(
        string $memberCode,
        string $connectionName,
        ?string $transactionCode = null,
    ): BinaryFileResponse {
        $fileName = 'detail-member-'.Str::slug($memberCode);

        if ($transactionCode !== null) {
            $fileName .= '-struk-'.Str::slug($transactionCode);
        }

        return Excel::download(
            new MemberDetailItemExport($memberCode, $connectionName, $transactionCode),
            $fileName.'.xlsx',
        );
    }

    private function visitPhotoUrl(mixed $photo, mixed $visitedAt): ?string
    {
        if (
            ! is_string($photo)
            || trim($photo) === ''
            || ! is_string($visitedAt)
            || trim($visitedAt) === ''
        ) {
            return null;
        }

        $photoName = preg_replace('/\.(?:jpe?g)\z/i', '', trim($photo));

        if (
            ! is_string($photoName)
            || ! preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/', $photoName)
        ) {
            return null;
        }

        $month = CarbonImmutable::parse($visitedAt)->format('Y-m');

        foreach (['jpg', 'jpeg'] as $extension) {
            $relativePath = "fotosurveyor/{$month}/{$photoName}.{$extension}";

            if (is_file(public_path($relativePath))) {
                return asset($relativePath);
            }
        }

        return null;
    }
}
