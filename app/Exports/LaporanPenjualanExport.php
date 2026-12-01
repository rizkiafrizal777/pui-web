<?php

namespace App\Exports;

use App\Models\Pesanan;
use App\Models\Pengguna;
use App\Models\ShiftKasir;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanPenjualanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle, ShouldAutoSize
{
    protected $dari;
    protected $sampai;
    protected $kasirId;
    protected $namaShift;
    protected $idShift;
    protected $namaKasir;
    protected $totalPendapatan = 0;
    protected $barisTerakhir = 0;

    /**
     * Constructor dengan parameter tanggal, kasir_id, nama_shift, dan id_shift.
     */
    public function __construct($dari, $sampai, $kasirId = null, $namaShift = null, $idShift = null)
    {
        $this->dari = $dari;
        $this->sampai = $sampai;
        $this->kasirId = $kasirId;
        $this->namaShift = $namaShift;
        $this->idShift = $idShift;

        // Ambil nama kasir jika kasirId ditentukan
        if ($this->kasirId) {
            $this->namaKasir = Pengguna::find($this->kasirId)?->nama ?? 'Semua Kasir';
        } else {
            $this->namaKasir = 'Semua Kasir';
        }
    }

    /**
     * Ambil data pesanan sesuai filter.
     */
    public function collection()
    {
        $start = Carbon::parse($this->dari)->startOfDay();
        $end = Carbon::parse($this->sampai)->endOfDay();

        $query = Pesanan::with(['pengguna', 'shiftKasir', 'itemPesanan'])
            ->whereBetween('tgl_pesanan', [$start, $end]);

        // Filter kasir jika ada
        if ($this->kasirId) {
            $query->where('id_pengguna', $this->kasirId);
        }

        // Filter shift jika ada
        if ($this->namaShift) {
            $namaShift = $this->namaShift;
            $dari = $this->dari;
            $sampai = $this->sampai;

            $query->where(function($q) use ($namaShift, $dari, $sampai) {
                $q->whereHas('shiftKasir', function($sq) use ($namaShift) {
                    $sq->where('nama_shift', $namaShift);
                })->orWhere(function($oq) use ($namaShift, $dari, $sampai) {
                    $oq->whereNull('id_shift')
                       ->whereHas('pengguna.shiftKasir', function($psq) use ($namaShift, $dari, $sampai) {
                           $psq->where('nama_shift', $namaShift)
                               ->whereBetween('tgl_shift', [$dari, $sampai]);
                       });
                });
            });
        }

        // Filter sesi shift spesifik jika ada
        if ($this->idShift) {
            $query->where('id_shift', $this->idShift);
        }

        $pesanans = $query->orderBy('tgl_pesanan', 'asc')->get();

        // Hitung total pendapatan untuk baris terakhir (hanya status 'selesai')
        $this->totalPendapatan = $pesanans->where('status', 'selesai')->sum('total_harga');
        
        // Baris terakhir: 5 baris headings + count($pesanans) data + 1 baris footer
        $this->barisTerakhir = count($pesanans) + 6; 

        $data = $pesanans->toArray();
        
        // Tambahkan baris footer total pendapatan
        $data[] = [
            'is_footer' => true,
            'total_pendapatan' => $this->totalPendapatan
        ];

        return collect($data);
    }

    /**
     * Map data untuk setiap baris di spreadsheet.
     */
    public function map($pesanan): array
    {
        // Jika baris footer
        if (isset($pesanan['is_footer'])) {
            return [
                '', '', '', '', '',
                'TOTAL PENDAPATAN', 
                $pesanan['total_pendapatan'], 
                '', ''
            ];
        }

        // Hitung total item dalam satu pesanan
        $totalItem = 0;
        if (isset($pesanan['item_pesanan']) && is_array($pesanan['item_pesanan'])) {
            foreach ($pesanan['item_pesanan'] as $item) {
                $totalItem += $item['jumlah'] ?? 0;
            }
        }

        // Keterangan sesi shift
        $sesiText = '-';
        if (isset($pesanan['shift_kasir']) && is_array($pesanan['shift_kasir'])) {
            $sesiText = '#' . $pesanan['shift_kasir']['id'] . ' (' . ucfirst($pesanan['shift_kasir']['nama_shift']) . ')';
        }

        return [
            $pesanan['kode_pesanan'],
            Carbon::parse($pesanan['tgl_pesanan'])->format('d-m-Y H:i'),
            $sesiText,
            $pesanan['no_meja'] ?? '-',
            $pesanan['pengguna']['nama'] ?? '-',
            $totalItem,
            $pesanan['total_harga'],
            strtoupper($pesanan['metode_bayar'] ?? '-'),
            strtoupper($pesanan['status'] ?? '-'),
        ];
    }

    /**
     * Header sheet dan header kolom tabel.
     */
    public function headings(): array
    {
        $shiftText = $this->namaShift ? ucfirst($this->namaShift) : 'Semua Shift';
        if ($this->idShift) {
            $shiftText .= ' (Sesi #' . $this->idShift . ')';
        }

        return [
            ['Laporan Penjualan Ngesis Coffee'],
            ['Periode  : ' . $this->dari . ' s/d ' . $this->sampai],
            ['Kasir    : ' . ($this->namaKasir ?? 'Semua Kasir')],
            ['Shift    : ' . $shiftText],
            [
                'Kode Pesanan',
                'Tanggal',
                'Sesi Shift',
                'No. Meja',
                'Kasir',
                'Total Item',
                'Total Harga',
                'Metode Bayar',
                'Status'
            ]
        ];
    }

    /**
     * Styling Excel.
     */
    public function styles(Worksheet $sheet)
    {
        // Merge cell untuk baris header info
        $sheet->mergeCells('A1:I1');
        $sheet->mergeCells('A2:I2');
        $sheet->mergeCells('A3:I3');
        $sheet->mergeCells('A4:I4');
        
        // Style judul utama
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Style info filter
        $sheet->getStyle('A2:A4')->getFont()->setItalic(true)->setSize(10);

        // Style header kolom tabel (baris 5)
        $sheet->getStyle('A5:I5')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
        $sheet->getStyle('A5:I5')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
        $sheet->getStyle('A5:I5')->getFill()->getStartColor()->setRGB('6F4E37'); // Warna tema kopi
        $sheet->getStyle('A5:I5')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // Format angka kolom total harga (kolom G)
        $sheet->getStyle('G6:G' . $this->barisTerakhir)->getNumberFormat()->setFormatCode('#,##0');

        // Style baris footer total pendapatan
        if ($this->barisTerakhir > 5) {
            $sheet->getStyle('F' . $this->barisTerakhir . ':G' . $this->barisTerakhir)->getFont()->setBold(true);
            $sheet->getStyle('A' . $this->barisTerakhir . ':I' . $this->barisTerakhir)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID);
            $sheet->getStyle('A' . $this->barisTerakhir . ':I' . $this->barisTerakhir)->getFill()->getStartColor()->setRGB('E9ECEF');
            $sheet->getStyle('F' . $this->barisTerakhir)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        }

        // Border tipis untuk seluruh tabel data
        $borderRange = 'A5:I' . $this->barisTerakhir;
        $sheet->getStyle($borderRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        return [];
    }

    /**
     * Nama sheet dalam file Excel.
     */
    public function title(): string
    {
        return 'Laporan Penjualan';
    }
}
