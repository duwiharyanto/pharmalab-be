<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
        }
        #tagihan-table {
            border-collapse: collapse;
            width: 100%;
            border: 1px solid #E0E5ED;
        }
        #tagihan-table td, #tagihan-table th {
            padding: 8px;
        }
        #tagihan-table th {
            padding-top: 12px;
            padding-bottom: 12px;
            text-align: left;
            font-size: 12px;
            background-color: #E0E5ED;
        }
        .custom-border {
            border: 1px solid #E0E5ED;
            color: black;
            border-top-right-radius: 15px;
            border-top-left-radius: 15px;
            margin-top: 15px;
        }
        .text-center {
            text-align: center;
        }
        .background-second {
            background: #EBF0F5;
            padding: 10px;
            line-height: 1.5;
            border-radius: 8px;
            margin-top: 10px;
        }
        .background-third {
            background: #FFF4F2;
            padding: 10px;
            line-height: 1.5;
            border-radius: 8px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="body-2">
        <div class="text-center">
            <img src="<?php echo e(url('images/invoice_header.png')); ?>" style="width: 100%; object-fit: contain;" alt="header">
        </div>
        <br>
        <div class="text-center">
            <span><b>Invoice <?php echo e($invoice->no_invoice); ?></b></span><br>
            <span><b>Lab <?php echo e($invoice->nama_laboratorium); ?></b></span>
        </div>
        <br>
        <table style="font-family: Arial, Helvetica, sans-serif; line-height: 1.7; font-size: 14px; width: 100%;">
            <tr>
                <td width="30%">ID</td>
                <td width="1%">:</td>
                <td><?php echo e($invoice->id_registrasi); ?></td>
            </tr>
            <tr>
                <td width="30%">NIM/NIK</td>
                <td width="1%">:</td>
                <td><?php echo e($invoice->no_induk); ?></td>
            </tr>
            <tr>
                <td width="30%">Nama</td>
                <td width="1%">:</td>
                <td><?php echo e($invoice->nama); ?></td>
            </tr>
            <tr>
                <td width="30%">Status</td>
                <td width="1%">:</td>
                <td><?php echo e($invoice->status); ?></td>
            </tr>
            <tr>
                <td width="30%">No. invoice</td>
                <td width="1%">:</td>
                <td><?php echo e($invoice->no_invoice); ?></td>
            </tr>
        </table>
        <table style="font-family: Arial, Helvetica, sans-serif; line-height: 1.7; font-size: 14px; width: 100%;" class="background-second">
            <tr>
                <td>Rekening</td>
                <td>:</td>
                <td><b>Bank Mandiri</b></td>
            </tr>
            <tr>
                <td>No. rekening</td>
                <td>:</td>
                <td><b>137-00-0747021-0</b></td>
            </tr>
            <tr>
                <td>a.n</td>
                <td>:</td>
                <td><b>Universitas Islam Indonesia - Lab farmasi</b></td>
            </tr>
        </table>
        <table width="100%" style="font-family: Arial, Helvetica, sans-serif; line-height: 1.5; font-size: 14px;" class="background-third">
            <tr>
                <td><span><i>Jika sudah melakukan pembayaran, silahkan lakukan verifikasi pembayaran dengan mengunggah bukti bayar. </i></span></td>
            </tr>
        </table>
        <div class="custom-border" style="padding-bottom: 0px; padding-top: 0px;">
            <table style="font-family: Arial, Helvetica, sans-serif; font-size: 16px; margin-top: 15px; margin-bottom: 15px; width: 100%;">
                <tr>
                    <td><span><b>Detail tagihan</b></span></td>
                </tr>
            </table>
        </div>
        <table id="tagihan-table">
            <thead>
                <tr>
                    <th style="text-align: left;">No</th>
                    <th style="text-align: left;">Tanggal</th>
                    <th style="text-align: left;">Jenis</th>
                    <th style="text-align: left;">Kode</th>
                    <th style="text-align: left;">Nama</th>
                    <th style="text-align: right;">Pemakaian</th>
                    <th style="text-align: right;">Satuan</th>
                    <th style="text-align: right;">Harga satuan (Rp)</th>
                    <th style="text-align: right;">Harga total (Rp)</th>
                </tr>
            </thead>
            <tbody style="font-size: 11px;">
                <?php $__currentLoopData = $invoice->invoice_detail; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $detail): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td style="text-align: left;"><?php echo e($index+1); ?></td>
                    <td style="text-align: left;"><?php echo e($detail->tgl_penambahan_barang); ?> WIB</td>
                    <td style="text-align: left;"><?php echo e($detail->jenis_barang->nama_jenis_barang); ?></td>
                    <td style="text-align: left;"><?php echo e($detail->kd_barang); ?></td>
                    <td style="text-align: left;"><?php echo e($detail->nama_barang); ?></td>
                    <td style="text-align: right;"><?php echo e($detail->jlh_penggunaan); ?></td>
                    <td style="text-align: left;"><?php echo e($detail->satuan); ?></td>
                    <td style="text-align: right;"><?php echo e(number_format($detail->harga_satuan, 0, ',', '.')); ?></td>
                    <td style="text-align: right;"><?php echo e(number_format($detail->harga_total, 0, ',', '.')); ?></td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <tr style="border: 1px solid #E0E5ED;">
                    <td colspan="8" style="font-weight: bold; text-align: left;">Nominal awal</td>
                    <td  style="font-weight: bold; text-align: right;"><?php echo e(number_format($invoice->besar_invoice, 0, ',', '.')); ?></td>
                </tr>
                <tr style="border: 1px solid #E0E5ED;">
                    <td colspan="8" style="font-weight: bold; text-align: left;">Potongan deposit</td>
                    <td  style="font-weight: bold; text-align: right;"><?php echo e(number_format($invoice->potongan_deposit, 0, ',', '.')); ?></td>
                </tr>
                <tr style="border: 1px solid #E0E5ED;">
                    <td colspan="8" style="font-weight: bold; text-align: left;">Total tagihan yang harus dibayarkan (Rp)</td>
                    <td  style="font-weight: bold; text-align: right;"><?php echo e(number_format($invoice->total_tagihan, 0, ',', '.')); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html><?php /**PATH /var/www/lab.pharmacy.uii.ac.id/be/resources/views/invoice.blade.php ENDPATH**/ ?>