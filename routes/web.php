<?php

use App\Http\Controllers\ActualSalesController;
use App\Http\Controllers\LogisticsReceivingController;
use App\Http\Controllers\ManualBookController;
use App\Http\Controllers\MemberDetailController;
use App\Http\Controllers\MonitoringPbController;
use App\Http\Controllers\PbActionController;
use App\Http\Controllers\PbAllController;
use App\Http\Controllers\PbItemController;
use App\Http\Controllers\PerformanceReportController;
use App\Http\Controllers\PerformanceReviewController;
use App\Http\Controllers\PluInfoController;
use App\Http\Controllers\PrasonasReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionCheckController;
use App\Http\Controllers\PurchaseOrderReportController;
use App\Http\Controllers\SalesExportController;
use App\Http\Controllers\SertimIppController;
use App\Http\Controllers\SlReportController;
use App\Http\Controllers\SoIcController;
use App\Http\Controllers\SonasReportController;
use App\Http\Middleware\EnsurePbWriteIp;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/info/detail-member', [MemberDetailController::class, 'index'])
        ->name('info.member');
    Route::get('/info/detail-member/suggestions', [MemberDetailController::class, 'suggestions'])
        ->name('info.member.suggestions');
    Route::get('/info/detail-member/popup/{panel}', [MemberDetailController::class, 'popup'])
        ->whereIn('panel', ['receipts', 'points', 'sales'])
        ->name('info.member.popup');
    Route::get('/info/detail-member/receipt-export', [MemberDetailController::class, 'exportReceipt'])
        ->name('info.member.receipt-export');
    Route::get('/info/detail-member/export', [MemberDetailController::class, 'export'])
        ->name('info.member.export');
    Route::get('/info/detail-promo', [PromotionCheckController::class, 'index'])
        ->name('info.promo');
    Route::get('/info/detail-promo/export', [PromotionCheckController::class, 'export'])
        ->name('info.promo.export');
    Route::get('/info/detail-promo/suggestions', [PromotionCheckController::class, 'suggestions'])
        ->name('info.promo.suggestions');
    Route::get('/info/detail-sertim-ipp', [SertimIppController::class, 'index'])
        ->name('info.sertim-ipp');
    Route::get('/cek/promo', function () {
        return redirect()->route('info.promo', request()->query());
    });
    Route::get('/logistics/penerimaan', [LogisticsReceivingController::class, 'index'])
        ->name('logistics.receiving');
    Route::get('/logistics/penerimaan/data/{tab}', [LogisticsReceivingController::class, 'refreshData'])
        ->whereIn('tab', ['suppliers', 'purchase-orders', 'items'])
        ->name('logistics.receiving.data');
    Route::get('/logistics/penerimaan/suppliers/{supplier}/returns', [LogisticsReceivingController::class, 'supplierReturns'])
        ->where('supplier', '[A-Za-z0-9_-]{1,10}')
        ->name('logistics.receiving.supplier-returns');
    Route::get('/sl/picker', [SlReportController::class, 'picker'])->name('sl.picker');
    Route::get('/performa/picking', [PerformanceReportController::class, 'picking'])
        ->name('performance.picking');
    Route::get('/performa/packing', [PerformanceReportController::class, 'packing'])
        ->name('performance.packing');
    Route::get('/performa/review', [PerformanceReviewController::class, 'index'])
        ->name('performance.review');
    Route::get('/sl/picker/details', [SlReportController::class, 'pickerDetails'])
        ->name('sl.picker.details');
    Route::get('/sl/picking', [SlReportController::class, 'picking'])->name('sl.picking');
    Route::prefix('/so/ic')->name('so.ic.')->group(function () {
        Route::get('/live', [SoIcController::class, 'live'])->name('live');
        Route::get('/live/progress/{stage}', [SoIcController::class, 'refreshProgress'])
            ->whereIn('stage', ['01', '02', '03', '04', '05'])
            ->name('live.progress');
        Route::get('/live/location-racks/data', [SoIcController::class, 'locationRackRows'])
            ->name('live.location-racks.data');
        Route::get('/live/location-racks', [SoIcController::class, 'locationRacks'])
            ->name('live.location-racks');
        Route::get('/hasil', [SoIcController::class, 'results'])->name('results');
        Route::get('/laporan', [SoIcController::class, 'report'])->name('report');
        Route::get('/rekap', [SoIcController::class, 'recap'])->name('recap');
    });
    Route::get('/so/prasonas/{report}', [PrasonasReportController::class, 'index'])
        ->where('report', '[a-z0-9-]+')
        ->name('so.prasonas.report');
    Route::get('/so/sonas/lokasi-print', [SonasReportController::class, 'locationPrint'])
        ->name('so.sonas.location-print');
    Route::get('/so/sonas/{report}', [SonasReportController::class, 'index'])
        ->whereIn('report', ['live-lhso', 'live-manual-so', 'rekap-lhso-plu', 'rekap-lhso-lokasi'])
        ->name('so.sonas.report');
    Route::get('/pb/all/data', [PbAllController::class, 'data'])->name('pb.all.data');
    Route::get('/pb/all', [PbAllController::class, 'index'])->name('pb.all');
    Route::get('/pb/all/export', [PbAllController::class, 'export'])->name('pb.all.export');
    Route::get('/monitoring/pb', [MonitoringPbController::class, 'index'])
        ->name('monitoring.pb');
    Route::post('/monitoring/pb/export', [MonitoringPbController::class, 'export'])
        ->name('monitoring.pb.export');
    Route::get('/pb/reports/{report}', [PurchaseOrderReportController::class, 'index'])
        ->name('pb.reports.show');
    Route::get('/pb/reports/{report}/export', [PurchaseOrderReportController::class, 'export'])
        ->name('pb.reports.export');
    Route::get('/pb/reports/{report}/copy', [PurchaseOrderReportController::class, 'copy'])
        ->name('pb.reports.copy');
    Route::get('/pb/items/details', [PbItemController::class, 'details'])
        ->name('pb.items.details');
    Route::get('/pb/items/location', [PbItemController::class, 'location'])
        ->name('pb.items.location');
    Route::get('/pb/actions/gift', [PbActionController::class, 'createGift'])
        ->name('pb.actions.gift.create');
    Route::post('/pb/actions/gift', [PbActionController::class, 'storeGift'])
        ->middleware(EnsurePbWriteIp::class)
        ->name('pb.actions.gift.store');
    Route::get('/pb/actions/driver-details', [PbActionController::class, 'driverDetails'])
        ->name('pb.actions.driver-details');
    Route::get('/pb/actions/loyalty', [PbActionController::class, 'loyalty'])
        ->name('pb.actions.loyalty.index');
    Route::get('/pb/actions/loyalty/details', [PbActionController::class, 'loyaltyDetails'])
        ->name('pb.actions.loyalty.details');
    Route::post('/pb/actions/loyalty', [PbActionController::class, 'updateLoyalty'])
        ->middleware(EnsurePbWriteIp::class)
        ->name('pb.actions.loyalty.update');
    Route::get('/pb/actions/request/{mode}', [PbActionController::class, 'requestForm'])
        ->whereIn('mode', ['create', 'edit'])
        ->name('pb.actions.request.form');
    Route::get('/manual-book/faq/ba-online', [ManualBookController::class, 'baOnline'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.faq.ba-online');
    Route::get('/manual-book/faq/daftar', [ManualBookController::class, 'faqIndex'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.faq.index');
    Route::get('/manual-book/faq/daftar/{slug}/buka', [ManualBookController::class, 'viewManual'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.faq.view');
    Route::get('/manual-book/faq/daftar/{slug}/download', [ManualBookController::class, 'downloadManual'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.faq.download');
    Route::get('/manual-book/faq/daftar/{slug}/{file}/buka', [ManualBookController::class, 'viewManualFile'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.faq.file.view');
    Route::get('/manual-book/faq/daftar/{slug}/{file}/download', [ManualBookController::class, 'downloadManualFile'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.faq.file.download');
    Route::get('/manual-book/link-ho', [ManualBookController::class, 'linksHo'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.links.ho');
    Route::get('/manual-book/edp/query', [ManualBookController::class, 'edpQuery'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.edp.query');
    Route::get('/manual-book/cek/actual-sales', [ActualSalesController::class, 'index'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.actual-sales');
    Route::post('/manual-book/cek/actual-sales/export', [ActualSalesController::class, 'export'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.actual-sales.export');
    Route::get('/manual-book/cek/actual-sales/details', [ActualSalesController::class, 'details'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.actual-sales.details');
    Route::get('/manual-book/cek/actual-sales/header-details', [ActualSalesController::class, 'headerDetails'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.actual-sales.header-details');
    Route::get('/manual-book/cek/actual-sales/cashback/details', [ActualSalesController::class, 'cashbackDetails'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.actual-sales.cashback.details');
    Route::post('/manual-book/cek/actual-sales/cashback/export', [ActualSalesController::class, 'exportCashback'])
        ->middleware('can:access-manual-book')
        ->name('manual-book.actual-sales.cashback.export');
    Route::post('/pb/actions/request', [PbActionController::class, 'saveRequest'])
        ->middleware(EnsurePbWriteIp::class)
        ->name('pb.actions.request.save');
    Route::get('/info/detail-plu', [PluInfoController::class, 'index'])->name('plu.info');
    Route::get('/info/detail-plu/suggestions', [PluInfoController::class, 'suggestions'])->name('plu.info.suggestions');
    Route::get('/info/detail-plu/summary', [PluInfoController::class, 'summary'])->name('plu.info.summary');
    Route::get('/info/detail-plu/panel', [PluInfoController::class, 'panel'])->name('plu.info.panel');
    Route::get('/data/plu', function () {
        return redirect()->route('plu.info', request()->query());
    });
    Route::get('/data/plu/{endpoint}', function (string $endpoint) {
        abort_unless(in_array($endpoint, ['suggestions', 'summary', 'panel'], true), 404);

        return redirect()->to(route("plu.info.{$endpoint}", request()->query()));
    });
    Route::get('/data/export/sales', [SalesExportController::class, 'index'])->name('sales.export');
    Route::post('/data/export/sales/download', [SalesExportController::class, 'export'])
        ->name('sales.export.download');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
});

require __DIR__.'/auth.php';
