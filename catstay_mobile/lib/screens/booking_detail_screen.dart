
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import '../theme/app_theme.dart';
import 'package:get/get.dart';
import 'cat_report_screen.dart';

class BookingDetailScreen extends StatelessWidget {
  final Map<String, dynamic> booking;

  const BookingDetailScreen({
    super.key,
    required this.booking,
  });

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

  // Card informasi
  Widget detailCard(List<Widget> children) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: AppTheme.border,
        ),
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
                        crossAxisAlignment:
                        CrossAxisAlignment.start,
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

                infoRow(
                  'Jenis Kamar',
                  booking['roomName'],
                ),

                infoRow(
                  'Tanggal Masuk',
                  formatDate(booking['checkIn']),
                ),

                infoRow(
                  'Tanggal Keluar',
                  formatDate(booking['checkOut']),
                ),

                infoRow(
                  'Durasi Penitipan',
                  '${booking['duration']} hari',
                ),
              ]),

              const SizedBox(height: 18),

              // Perawatan tambahan
              detailCard([
                sectionTitle('Perawatan Tambahan'),

                infoRow(
                  'Grooming',
                  booking['grooming'] == true
                      ? 'Ya'
                      : 'Tidak',
                ),

                infoRow(
                  'Makanan Tambahan',
                  booking['extraFood'] == true
                      ? 'Ya'
                      : 'Tidak',
                ),

                const Divider(
                  color: AppTheme.border,
                ),

                infoRow(
                  'Catatan Khusus',
                  (booking['notes'] ?? '')
                      .toString()
                      .trim()
                      .isEmpty
                      ? '-'
                      : booking['notes'].toString(),
                ),
              ]),

              const SizedBox(height: 18),

              // Informasi pembayaran
              detailCard([
                sectionTitle('Informasi Pembayaran'),

                infoRow(
                  'Metode Pembayaran',
                  booking['paymentMethod'],
                ),

                infoRow(
                  'Status Pembayaran',
                  'Belum Diverifikasi',
                ),

                const SizedBox(height: 8),

                const Divider(
                  color: AppTheme.border,
                ),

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

              // Tombol laporan kondisi kucing
              SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton.icon(
                  onPressed: () {
                    Get.to(
                          () => CatReportScreen(
                        booking: booking,
                      ),
                    );
                  },
                  icon: const Icon(
                    Icons.assignment_outlined,
                  ),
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
