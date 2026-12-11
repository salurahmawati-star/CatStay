import 'dart:io';

import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';

import '../theme/app_theme.dart';

import 'package:get/get.dart';

import 'cat_report_screen.dart';
import '../controllers/booking_controller.dart';
import '../services/api_service.dart';
import '../services/storage_service.dart';
import '../config/api_config.dart';

import 'package:http/http.dart' as http;
import 'package:file_picker/file_picker.dart';

class BookingDetailScreen extends StatefulWidget {
  final Map<String, dynamic> booking;

  const BookingDetailScreen({super.key, required this.booking});

  @override
  State<BookingDetailScreen> createState() => _BookingDetailScreenState();
}

class _BookingDetailScreenState extends State<BookingDetailScreen> {
  late Map<String, dynamic> booking = widget.booking;
  bool busy = false;
  @override
  void initState() {
    super.initState();
    refresh();
  }

  Future<void> refresh() async {
    if (busy) return;
    setState(() => busy = true);
    try {
      final data = await Get.find<BookingController>().detail(
        booking['bookingId'],
      );
      if (mounted) setState(() => booking = data);
    } catch (e) {
      if (mounted) Get.snackbar('Gagal memuat', e.toString());
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> action(Future<void> Function() run) async {
    if (busy) return;
    setState(() => busy = true);
    try {
      await run();
    } catch (e) {
      if (mounted) Get.snackbar('Gagal', e.toString());
    } finally {
      if (mounted) setState(() => busy = false);
    }
    if (mounted) await refresh();
  }

  Future<void> pay() async {
    final method = await showDialog<String>(
      context: context,
      builder: (ctx) => SimpleDialog(
        title: const Text('Metode Pembayaran'),
        children: [
          for (final entry in {
            'cash': 'Bayar di Tempat',
            'bank_transfer': 'Transfer Bank',
            'e_wallet': 'E-Wallet',
          }.entries)
            SimpleDialogOption(
              onPressed: () => Navigator.pop(ctx, entry.key),
              child: Text(entry.value),
            ),
        ],
      ),
    );
    if (method == null || !mounted) return;
    await action(() async {
      await ApiService.post('/bookings/${booking['bookingId']}/payment', {
        'payment_method': method,
      });
    });
  }

  Future<void> uploadProof() async {
    final result = await FilePicker.pickFiles(
      type: FileType.custom,
      allowedExtensions: ['jpg', 'jpeg', 'png', 'pdf'],
    );
    if (result.isEmpty || !mounted) return;
    final file = result.single;
    final path = file.path;
    if (path == null) {
      Get.snackbar('Perhatian', 'File harus dapat diakses.');
      return;
    }
    try {
      final size = await File(path).length();
      if (!mounted) return;
      if (size > 5 * 1024 * 1024) {
        Get.snackbar('Perhatian', 'File maksimal 5 MB.');
        return;
      }
    } catch (_) {
      if (mounted) Get.snackbar('Gagal', 'File tidak dapat dibaca.');
      return;
    }
    await action(() async {
      final token = await StorageService.getToken();
      final request = http.MultipartRequest(
        'POST',
        Uri.parse(
          '${ApiConfig.baseUrl}/bookings/${booking['bookingId']}/payment/proof',
        ),
      );
      request.headers.addAll({
        'Accept': 'application/json',
        'Authorization': 'Bearer $token',
      });
      request.files.add(
        await http.MultipartFile.fromPath('file', path, filename: file.name),
      );
      final response = await request.send().timeout(ApiConfig.timeout);
      await response.stream.drain<void>().timeout(ApiConfig.timeout);
      if (response.statusCode < 200 || response.statusCode >= 300) {
        throw ApiException('Upload gagal (${response.statusCode}).');
      }
    });
  }

  // Format rupiah
  String rupiah(int amount) {
    return NumberFormat.currency(
      locale: 'id_ID',
      symbol: 'Rp',
      decimalDigits: 0,
    ).format(amount);
  }

  // Format tanggal
  String formatDate(DateTime date) {
    return DateFormat('dd/MM/yyyy').format(date);
  }

  // Judul bagian
  Widget sectionTitle(String title) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Text(
        title,
        style: GoogleFonts.poppins(
          fontSize: 16,
          fontWeight: FontWeight.w600,
          color: AppTheme.brown,
        ),
      ),
    );
  }

  // Baris informasi
  Widget infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 7),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: GoogleFonts.poppins(fontSize: 13, color: AppTheme.brown),
            ),
          ),

          const SizedBox(width: 12),

          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: GoogleFonts.poppins(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: AppTheme.brown,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // Card informasi
  Widget detailCard(List<Widget> children) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: children,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.background,

      appBar: AppBar(
        centerTitle: true,
        surfaceTintColor: Colors.transparent,
        title: Text(
          'Detail Pesanan',
          style: GoogleFonts.poppins(
            fontSize: 18,
            fontWeight: FontWeight.w600,
            color: AppTheme.brown,
          ),
        ),
      ),

      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Status pemesanan
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(22),
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Column(
                  children: [
                    const Icon(
                      Icons.receipt_long_outlined,
                      size: 48,
                      color: AppTheme.primary,
                    ),

                    const SizedBox(height: 12),

                    Text(
                      booking['status'],
                      textAlign: TextAlign.center,
                      style: GoogleFonts.poppins(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 8),

                    Text(
                      'Nomor Pesanan',
                      style: GoogleFonts.poppins(
                        fontSize: 12,
                        color: AppTheme.brown,
                      ),
                    ),

                    Text(
                      booking['id'],
                      style: GoogleFonts.poppins(
                        fontSize: 13,
                        fontWeight: FontWeight.w500,
                        color: AppTheme.brown,
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 22),

              // Informasi kucing
              detailCard([
                sectionTitle('Informasi Kucing'),

                Row(
                  children: [
                    Container(
                      width: 65,
                      height: 65,
                      decoration: BoxDecoration(
                        color: AppTheme.peach,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(
                        Icons.pets,
                        size: 32,
                        color: AppTheme.primary,
                      ),
                    ),

                    const SizedBox(width: 14),

                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            booking['catName'] ?? '-',
                            style: GoogleFonts.poppins(
                              fontSize: 17,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.brown,
                            ),
                          ),

                          const SizedBox(height: 5),

                          Text(
                            booking['catBreed'] ?? '-',
                            style: GoogleFonts.poppins(
                              fontSize: 13,
                              color: AppTheme.brown,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ]),

              const SizedBox(height: 18),

              // Informasi penitipan
              detailCard([
                sectionTitle('Informasi Penitipan'),

                infoRow('Jenis Kamar', booking['roomName']),

                infoRow('Tanggal Masuk', formatDate(booking['checkIn'])),

                infoRow('Tanggal Keluar', formatDate(booking['checkOut'])),

                infoRow('Durasi Penitipan', '${booking['duration']} hari'),
              ]),

              const SizedBox(height: 18),

              // Perawatan tambahan
              detailCard([
                sectionTitle('Perawatan Tambahan'),

                for (final service in booking['services'] as List? ?? [])
                  infoRow(service['name'].toString(), 'Ya'),
                if ((booking['services'] as List? ?? []).isEmpty)
                  infoRow('Perawatan', 'Tidak ada'),
                const Divider(color: AppTheme.border),

                infoRow(
                  'Catatan Khusus',
                  (booking['notes'] ?? '').toString().trim().isEmpty
                      ? '-'
                      : booking['notes'].toString(),
                ),
              ]),

              const SizedBox(height: 18),

              // Informasi pembayaran
              detailCard([
                sectionTitle('Informasi Pembayaran'),

                infoRow('Metode Pembayaran', booking['paymentMethod']),

                infoRow('Status Pembayaran', booking['paymentStatus']),

                const SizedBox(height: 8),

                const Divider(color: AppTheme.border),

                const SizedBox(height: 8),

                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Total Biaya',
                        style: GoogleFonts.poppins(
                          fontSize: 15,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.brown,
                        ),
                      ),
                    ),

                    Text(
                      rupiah(booking['total']),
                      style: GoogleFonts.poppins(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.primary,
                      ),
                    ),
                  ],
                ),
              ]),

              const SizedBox(height: 24),

              if (busy) const LinearProgressIndicator(),
              if (booking['rawStatus'] == 'pending' &&
                  (booking['payment'] == null ||
                      booking['payment']['status'] == 'rejected'))
                ElevatedButton(
                  onPressed: busy ? null : pay,
                  child: const Text('Pilih / Ulangi Pembayaran'),
                ),
              if (booking['rawStatus'] == 'pending' &&
                  booking['payment']?['status'] == 'pending' &&
                  booking['payment']?['payment_method'] != 'cash')
                ElevatedButton(
                  onPressed: busy ? null : uploadProof,
                  child: const Text('Upload Bukti Pembayaran'),
                ),
              if (booking['rawStatus'] == 'pending' &&
                  (booking['payment'] == null ||
                      booking['payment']['status'] == 'rejected'))
                OutlinedButton(
                  onPressed: busy
                      ? null
                      : () async {
                          final ok = await showDialog<bool>(
                            context: context,
                            builder: (ctx) => AlertDialog(
                              title: const Text('Batalkan pesanan?'),
                              actions: [
                                TextButton(
                                  onPressed: () => Navigator.pop(ctx, false),
                                  child: const Text('Tidak'),
                                ),
                                TextButton(
                                  onPressed: () => Navigator.pop(ctx, true),
                                  child: const Text('Ya'),
                                ),
                              ],
                            ),
                          );
                          if (ok == true && mounted) {
                            await action(() async {
                              await ApiService.put(
                                '/bookings/${booking['bookingId']}/cancel',
                                {},
                              );
                            });
                          }
                        },
                  child: const Text('Batalkan Pesanan'),
                ),
              TextButton(
                onPressed: busy ? null : refresh,
                child: const Text('Muat Ulang'),
              ),
              // Tombol laporan kondisi kucing
              SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton.icon(
                  onPressed: () {
                    Get.to(() => CatReportScreen(booking: booking));
                  },
                  icon: const Icon(Icons.assignment_outlined),
                  label: Text(
                    'Lihat Laporan Kondisi Kucing',
                    style: GoogleFonts.poppins(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primary,
                    foregroundColor: Colors.white,
                    elevation: 0,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
              ),

              const SizedBox(height: 16),
            ],
          ),
        ),
      ),
    );
  }
}
