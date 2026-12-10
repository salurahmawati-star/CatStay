
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import '../theme/app_theme.dart';
import 'package:get/get.dart';
import 'payment_screen.dart';

class BookingSummaryScreen extends StatelessWidget {
  final Map<String, Object> room;
  final Map<String, String> cat;
  final DateTime checkIn;
  final DateTime checkOut;
  final int duration;
  final bool grooming;
  final bool extraFood;
  final String notes;

  const BookingSummaryScreen({
    super.key,
    required this.room,
    required this.cat,
    required this.checkIn,
    required this.checkOut,
    required this.duration,
    required this.grooming,
    required this.extraFood,
    required this.notes,
  });

  // Mengubah harga kamar menjadi angka
  int get roomPrice {
    return int.parse(
      room['price'].toString().replaceAll(
        RegExp(r'[^0-9]'),
        '',
      ),
    );
  }

  // Perhitungan biaya
  int get roomTotal => roomPrice * duration;

  int get groomingTotal => grooming ? 35000 : 0;

  int get foodTotal => extraFood ? 15000 : 0;

  int get total => roomTotal + groomingTotal + foodTotal;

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
      padding: const EdgeInsets.only(bottom: 14),
      child: Text(
        title,
        style: GoogleFonts.poppins(
          fontSize: 17,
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
              style: GoogleFonts.poppins(
                fontSize: 13,
                color: AppTheme.brown,
              ),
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

  // Container informasi
  Widget summaryCard(List<Widget> children) {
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
          'Estimasi Biaya',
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
              Text(
                'Ringkasan Pemesanan',
                style: GoogleFonts.poppins(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 8),

              Text(
                'Periksa kembali data pemesanan sebelum melanjutkan pembayaran.',
                style: GoogleFonts.poppins(
                  fontSize: 13,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 24),

              // Informasi penitipan
              summaryCard([
                sectionTitle('Detail Penitipan'),

                infoRow(
                  'Jenis Kamar',
                  room['name'].toString(),
                ),

                infoRow(
                  'Nama Kucing',
                  cat['name'] ?? '-',
                ),

                infoRow(
                  'Ras Kucing',
                  cat['breed'] ?? '-',
                ),

                infoRow(
                  'Tanggal Masuk',
                  formatDate(checkIn),
                ),

                infoRow(
                  'Tanggal Keluar',
                  formatDate(checkOut),
                ),

                infoRow(
                  'Durasi',
                  '$duration hari',
                ),

                infoRow(
                  'Catatan Khusus',
                  notes.isEmpty ? '-' : notes,
                ),
              ]),

              const SizedBox(height: 20),

              // Rincian biaya
              summaryCard([
                sectionTitle('Rincian Biaya'),

                infoRow(
                  'Harga kamar /hari',
                  rupiah(roomPrice),
                ),

                infoRow(
                  'Penitipan ($duration hari)',
                  rupiah(roomTotal),
                ),

                infoRow(
                  'Grooming',
                  grooming ? rupiah(groomingTotal) : '-',
                ),

                infoRow(
                  'Makanan Tambahan',
                  extraFood ? rupiah(foodTotal) : '-',
                ),

                const SizedBox(height: 10),

                const Divider(
                  color: AppTheme.border,
                ),

                const SizedBox(height: 10),

                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Total Biaya',
                        style: GoogleFonts.poppins(
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.brown,
                        ),
                      ),
                    ),

                    Text(
                      rupiah(total),
                      style: GoogleFonts.poppins(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.primary,
                      ),
                    ),
                  ],
                ),
              ]),

              const SizedBox(height: 20),

              // Informasi tambahan
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.info_outline,
                      color: AppTheme.brown,
                    ),

                    const SizedBox(width: 12),

                    Expanded(
                      child: Text(
                        'Pastikan seluruh informasi pemesanan sudah benar.',
                        style: GoogleFonts.poppins(
                          fontSize: 12,
                          color: AppTheme.brown,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),

      // Tombol pembayaran
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: SizedBox(
            height: 54,
            child: ElevatedButton(
              onPressed: () {
                Get.to(
                      () => PaymentScreen(
                    room: room,
                    cat: cat,
                    checkIn: checkIn,
                    checkOut: checkOut,
                    duration: duration,
                    total: total,
                    grooming: grooming,
                    extraFood: extraFood,
                    notes: notes,
                  ),
                );
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: Text(
                'Lanjut ke Pembayaran',
                style: GoogleFonts.poppins(
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
