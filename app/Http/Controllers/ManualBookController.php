<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

class ManualBookController extends Controller
{
    private const MANUAL_DOCUMENTS = [
        'panduan-login-2fa' => [
            'title' => 'Panduan Login 2FA IRK dan ESS Online',
            'description' => 'Panduan aktivasi dan penggunaan verifikasi dua langkah untuk IRK dan ESS Online.',
            'files' => [
                'panduan-login-2fa-irk-ess' => [
                    'title' => 'panduan-login-2fa-irk-ess.pdf',
                    'filename' => 'panduan-login-2fa-irk-ess.pdf',
                    'path' => 'panduan-login-2fa-irk-ess.pdf',
                ],
            ],
        ],
        'setting-koneksi-swagger-spi' => [
            'title' => 'Setting Koneksi Swagger SPI',
            'description' => 'Panduan pengaturan koneksi Swagger SPI.',
            'files' => [
                'setting-koneksi-swagger-spi' => [
                    'title' => 'Setting Koneksi Swagger SPI.docx',
                    'filename' => 'Setting Koneksi Swagger SPI.docx',
                    'path' => 'Setting Koneksi Swagger SPI.docx',
                ],
            ],
        ],
        'manual-book-dta4-encrypted' => [
            'title' => 'MANUAL BOOK DTA4 Encrypted',
            'description' => 'Panduan penggunaan DTA4 Encrypted.',
            'files' => [
                'manual-book-dta4-encrypted' => [
                    'title' => 'MANUAL BOOK DTA4 Encrypted.doc',
                    'filename' => 'MANUAL BOOK DTA4 Encrypted.doc',
                    'path' => 'MANUAL BOOK DTA4 Encrypted.doc',
                ],
            ],
        ],
        'manual-book-fingerprint-android' => [
            'title' => 'Manual Book - Fingerprint Android 2.0.1',
            'description' => 'Panduan penggunaan Fingerprint Android.',
            'files' => [
                'manual-book-fingerprint-android' => [
                    'title' => 'Manual Book - Fingerprint Android_2.0.1.pdf',
                    'filename' => 'Manual Book - Fingerprint Android_2.0.1.pdf',
                    'path' => 'Manual Book - Fingerprint Android_2.0.1.pdf',
                ],
            ],
        ],
        'tahap-impor-upload-psiap' => [
            'title' => 'Tahap Impor dan Upload di PSIAP',
            'description' => 'Panduan tahapan impor dan unggah di PSIAP.',
            'files' => [
                'tahap-impor-upload-psiap' => [
                    'title' => 'Tahap Impor dan Upload di PSIAP.pdf',
                    'filename' => 'Tahap Impor dan Upload di PSIAP.pdf',
                    'path' => 'Tahap Impor dan Upload di PSIAP.pdf',
                ],
            ],
        ],
        'manual-book-web-get-pb' => [
            'title' => 'Manual Book Web Get PB',
            'description' => 'Panduan penggunaan aplikasi Web Get PB.',
            'files' => [
                'manual-book-web-get-pb' => [
                    'title' => 'Manual Book Web Get PB.docx',
                    'filename' => 'Manual Book Web Get PB.docx',
                    'path' => 'Manual Book Web Get PB.docx',
                ],
            ],
        ],
        'manual-book-soic-web' => [
            'title' => 'Manual Book SOIC - Web',
            'description' => 'Panduan penggunaan SOIC Web.',
            'files' => [
                'manual-book-soic-web' => [
                    'title' => 'Manual Book SOIC - Web .pdf',
                    'filename' => 'Manual Book SOIC - Web .pdf',
                    'path' => 'Manual Book SOIC - Web .pdf',
                ],
            ],
        ],
        'surveyor-prod-apps' => [
            'title' => 'Surveyor Prod Apps',
            'description' => 'Panduan, format akun, dan aplikasi untuk Surveyor Prod Apps.',
            'files' => [
                'format-akun-cms-surveyor' => [
                    'title' => 'FORMAT AKUN CMS SURVEYOR.txt',
                    'filename' => 'FORMAT AKUN CMS SURVEYOR.txt',
                    'path' => 'surveyor-prod-apps/FORMAT AKUN CMS SURVEYOR.txt',
                ],
                'surveyor-android-app' => [
                    'title' => 'Surveyor  1.1.11(50).apk',
                    'filename' => 'Surveyor  1.1.11(50).apk',
                    'path' => 'surveyor-prod-apps/Surveyor  1.1.11(50).apk',
                ],
                'panduan-akuisisi-member' => [
                    'title' => '[Surveyor] Panduan Pengguna Akuisisi Member Updated.pdf',
                    'filename' => '[Surveyor] Panduan Pengguna Akuisisi Member Updated.pdf',
                    'path' => 'surveyor-prod-apps/[Surveyor] Panduan Pengguna Akuisisi Member Updated.pdf',
                ],
                'panduan-calon-member' => [
                    'title' => '[Surveyor] Panduan Pengguna Calon Member.pdf',
                    'filename' => '[Surveyor] Panduan Pengguna Calon Member.pdf',
                    'path' => 'surveyor-prod-apps/[Surveyor] Panduan Pengguna Calon Member.pdf',
                ],
                'panduan-manage-area-survey' => [
                    'title' => '[Surveyor] Panduan Pengguna Manage Area Survey.pdf',
                    'filename' => '[Surveyor] Panduan Pengguna Manage Area Survey.pdf',
                    'path' => 'surveyor-prod-apps/[Surveyor] Panduan Pengguna Manage Area Survey.pdf',
                ],
                'panduan-mutasi-cabang-advisor' => [
                    'title' => '[Surveyor] Panduan Pengguna Mutasi Cabang Advisor.pdf',
                    'filename' => '[Surveyor] Panduan Pengguna Mutasi Cabang Advisor.pdf',
                    'path' => 'surveyor-prod-apps/[Surveyor] Panduan Pengguna Mutasi Cabang Advisor.pdf',
                ],
            ],
        ],
        'retur-kebutuhan-spi-to-igr' => [
            'title' => 'Retur Kebutuhan SPI TO IGR',
            'description' => 'Dokumen panduan proses retur dan pengadaan SPI ke IGR.',
            'files' => [
                'pengadaan-igr-draft-replenishment-ias-spi' => [
                    'title' => 'Pengadaan Barang SPI dari IGR - Drafr Replenishment - IAS [ KHUSUS SPI ].pdf',
                    'filename' => 'Pengadaan Barang SPI dari IGR - Drafr Replenishment - IAS [ KHUSUS SPI ].pdf',
                    'path' => 'retur-kebutuhan-spi-to-igr/Pengadaan Barang SPI dari IGR - Drafr Replenishment - IAS [ KHUSUS SPI ].pdf',
                ],
                'pengadaan-igr-pembentukan-sj-igr' => [
                    'title' => 'Pengadaan Barang SPI dari IGR - Pembentukan SJ - Web Replenishment [ KHUSUS IGR ].pdf',
                    'filename' => 'Pengadaan Barang SPI dari IGR - Pembentukan SJ - Web Replenishment [ KHUSUS IGR ].pdf',
                    'path' => 'retur-kebutuhan-spi-to-igr/Pengadaan Barang SPI dari IGR - Pembentukan SJ - Web Replenishment [ KHUSUS IGR ].pdf',
                ],
                'retur-kebutuhan-spi' => [
                    'title' => 'Retur Kebutuhan SPI.pdf',
                    'filename' => 'Retur Kebutuhan SPI.pdf',
                    'path' => 'retur-kebutuhan-spi-to-igr/Retur Kebutuhan SPI.pdf',
                ],
            ],
        ],
        'pb-mdih-ke-icc' => [
            'title' => 'PB MDIH KE ICC',
            'description' => 'Dokumen panduan proses PB MDIH ke ICC.',
            'files' => [
                'manual-book-member-mdih' => [
                    'title' => 'Manual Book Member MDIH.pdf',
                    'filename' => 'Manual Book Member MDIH.pdf',
                    'path' => 'pb-mdih-ke-icc/Manual Book Member MDIH.pdf',
                ],
                'manual-book-pb-icc-spi' => [
                    'title' => 'Manual Book PB dari ICC di SPI.pdf',
                    'filename' => 'Manual Book PB dari ICC di SPI.pdf',
                    'path' => 'pb-mdih-ke-icc/Manual Book PB dari ICC di SPI.pdf',
                ],
                'manual-book-pengadaan-mdih-icc' => [
                    'title' => 'Manual Book Pengadaan Barang MDIH ke ICC.pdf',
                    'filename' => 'Manual Book Pengadaan Barang MDIH ke ICC.pdf',
                    'path' => 'pb-mdih-ke-icc/Manual Book Pengadaan Barang MDIH ke ICC.pdf',
                ],
            ],
        ],
    ];

    public function baOnline(): Response
    {
        $manual = json_decode(
            file_get_contents(resource_path('manual-book/ba-online.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        return Inertia::render('ManualBook/BaOnline', [
            'manual' => $manual,
        ]);
    }

    public function linksHo(): Response
    {
        return Inertia::render('ManualBook/HoLinks');
    }

    public function edpQuery(): Response
    {
        return Inertia::render('ManualBook/EdpQuery');
    }

    public function faqIndex(): Response
    {
        $manuals = [];

        foreach (self::MANUAL_DOCUMENTS as $slug => $document) {
            $files = [];

            foreach ($document['files'] as $fileSlug => $file) {
                $files[] = [
                    'slug' => $fileSlug,
                    'title' => $file['title'],
                    'canPreview' => $this->canPreview($file),
                    'viewUrl' => route('manual-book.faq.file.view', [
                        'slug' => $slug,
                        'file' => $fileSlug,
                    ]),
                    'downloadUrl' => route('manual-book.faq.file.download', [
                        'slug' => $slug,
                        'file' => $fileSlug,
                    ]),
                ];
            }

            $manuals[] = [
                'slug' => $slug,
                'title' => $document['title'],
                'description' => $document['description'],
                'files' => $files,
            ];
        }

        return Inertia::render('ManualBook/FaqIndex', [
            'manuals' => $manuals,
        ]);
    }

    public function viewManual(string $slug): BinaryFileResponse
    {
        $file = $this->singleManualFile($slug);

        return $this->viewFile($file);
    }

    public function downloadManual(string $slug): BinaryFileResponse
    {
        $file = $this->singleManualFile($slug);

        return $this->downloadFile($file);
    }

    public function viewManualFile(string $slug, string $file): BinaryFileResponse
    {
        return $this->viewFile($this->manualFile($slug, $file));
    }

    public function downloadManualFile(string $slug, string $file): BinaryFileResponse
    {
        return $this->downloadFile($this->manualFile($slug, $file));
    }

    /**
     * @param  array{title: string, filename: string, path: string}  $file
     */
    private function viewFile(array $file): BinaryFileResponse
    {
        return response()->file($this->manualFilePath($file), [
            'Content-Type' => $this->mimeType($file),
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $file['filename']),
        ]);
    }

    /**
     * @param  array{title: string, filename: string, path: string}  $file
     */
    private function downloadFile(array $file): BinaryFileResponse
    {
        return response()->download(
            $this->manualFilePath($file),
            $file['filename'],
            ['Content-Type' => $this->mimeType($file)],
        );
    }

    /**
     * @return array{title: string, filename: string, path: string}
     */
    private function singleManualFile(string $slug): array
    {
        abort_unless(isset(self::MANUAL_DOCUMENTS[$slug]), 404);

        $files = self::MANUAL_DOCUMENTS[$slug]['files'];
        abort_unless(count($files) === 1, 404);

        return array_values($files)[0];
    }

    /**
     * @return array{title: string, filename: string, path: string}
     */
    private function manualFile(string $slug, string $file): array
    {
        abort_unless(isset(self::MANUAL_DOCUMENTS[$slug]['files'][$file]), 404);

        return self::MANUAL_DOCUMENTS[$slug]['files'][$file];
    }

    /**
     * @param  array{title: string, filename: string, path: string}  $file
     */
    private function manualFilePath(array $file): string
    {
        $path = resource_path('manual-book/'.$file['path']);
        abort_unless(is_file($path), 404);

        return $path;
    }

    /**
     * @param  array{title: string, filename: string, path: string}  $file
     */
    private function canPreview(array $file): bool
    {
        return in_array(strtolower(pathinfo($file['filename'], PATHINFO_EXTENSION)), ['pdf', 'txt'], true);
    }

    /**
     * @param  array{title: string, filename: string, path: string}  $file
     */
    private function mimeType(array $file): string
    {
        return match (strtolower(pathinfo($file['filename'], PATHINFO_EXTENSION))) {
            'apk' => 'application/vnd.android.package-archive',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain; charset=UTF-8',
            default => abort(404),
        };
    }
}
