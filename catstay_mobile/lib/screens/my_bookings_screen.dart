import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';

import '../theme/app_theme.dart';
import '../controllers/booking_controller.dart';
import 'booking_detail_screen.dart';

class MyBookingsScreen extends StatefulWidget {
  const MyBookingsScreen({super.key});

  @override
  State<MyBookingsScreen> createState() => _MyBookingsScreenState();
}

class _MyBookingsScreenState extends State<MyBookingsScreen> {
  final bookingController = Get.isRegistered<BookingController>()
      ? Get.find<BookingController>()
      : Get.put(BookingController(), permanent: true);
  @override
  void initState() {
    super.initState();
    bookingController.loadBookings();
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

  // Card pesanan
  Widget bookingCard(BuildContext context, Map<String, dynamic> booking) {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Nomor dan status pesanan
          Row(
            children: [
              Expanded(
                child: Text(
                  booking['id'],
                  style: GoogleFonts.poppins(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: AppTheme.brown,
                  ),
                ),
              ),

              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  booking['status'],
                  style: GoogleFonts.poppins(
                    fontSize: 10,
                    fontWeight: FontWeight.w500,
                    color: AppTheme.brown,
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 12),

          const Divider(color: AppTheme.border),

          const SizedBox(height: 12),

          // Informasi kamar dan kucing
          Row(
            children: [
              Container(
                width: 70,
                height: 80,
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  booking['roomIcon'] as IconData,
                  color: AppTheme.primary,
                  size: 35,
                ),
              ),

              const SizedBox(width: 14),

              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      booking['roomName'],
                      style: GoogleFonts.poppins(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 5),

                    Text(
                      'Kucing: ${booking['catName']}',
                      style: GoogleFonts.poppins(
                        fontSize: 12,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 5),

                    Text(
                      '${booking['duration']} hari',
                      style: GoogleFonts.poppins(
                        fontSize: 12,
                        color: AppTheme.brown,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),

          const SizedBox(height: 18),

          // Tanggal penitipan
          Row(
            children: [
              const Icon(
                Icons.calendar_today_outlined,
                color: AppTheme.primary,
                size: 18,
              ),

              const SizedBox(width: 8),

              Expanded(
                child: Text(
                  '${formatDate(booking['checkIn'])} - '
                  '${formatDate(booking['checkOut'])}',
                  style: GoogleFonts.poppins(
                    fontSize: 12,
                    color: AppTheme.brown,
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 14),

          const Divider(color: AppTheme.border),

          const SizedBox(height: 10),

          // Total pembayaran
          Row(
            children: [
              Expanded(
                child: Text(
                  'Total Biaya',
                  style: GoogleFonts.poppins(
                    fontSize: 13,
                    color: AppTheme.brown,
                  ),
                ),
              ),

              Text(
                rupiah(booking['total']),
                style: GoogleFonts.poppins(
                  fontSize: 17,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.primary,
                ),
              ),
            ],
          ),

          const SizedBox(height: 16),

          // Tombol detail pesanan
          SizedBox(
            width: double.infinity,
            height: 44,
            child: OutlinedButton(
              onPressed: () async {
                await Get.to(() => BookingDetailScreen(booking: booking));
                await bookingController.loadBookings();
              },
              style: OutlinedButton.styleFrom(
                foregroundColor: AppTheme.primary,
                side: const BorderSide(color: AppTheme.primary),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              child: Text(
                'Lihat Detail',
                style: GoogleFonts.poppins(
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ),
          ),
        ],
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
          'Pesanan Saya',
          style: GoogleFonts.poppins(
            fontSize: 18,
            fontWeight: FontWeight.w600,
            color: AppTheme.brown,
          ),
        ),
      ),

      body: SafeArea(
        child: Obx(() {
          if (bookingController.loading.value) {
            return const Center(child: CircularProgressIndicator());
          }
          if (bookingController.error.value.isNotEmpty) {
            return Center(
              child: TextButton(
                onPressed: bookingController.loadBookings,
                child: Text(bookingController.error.value),
              ),
            );
          }
          // Tampilan jika belum ada pesanan
          if (bookingController.bookings.isEmpty) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Container(
                      width: 110,
                      height: 110,
                      decoration: const BoxDecoration(
                        color: AppTheme.peach,
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.receipt_long_outlined,
                        size: 55,
                        color: AppTheme.primary,
                      ),
                    ),

                    const SizedBox(height: 24),

                    Text(
                      'Belum Ada Pesanan',
                      style: GoogleFonts.poppins(
                        fontSize: 20,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 10),

                    Text(
                      'Pesanan penitipan kucingmu '
                      'akan ditampilkan di sini.',
                      textAlign: TextAlign.center,
                      style: GoogleFonts.poppins(
                        fontSize: 13,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 24),

                    ElevatedButton(
                      onPressed: () => Get.back(),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.primary,
                        foregroundColor: Colors.white,
                      ),
                      child: const Text('Pesan Sekarang'),
                    ),
                  ],
                ),
              ),
            );
          }

          // Tampilan daftar pesanan
          return RefreshIndicator(
            onRefresh: bookingController.loadBookings,
            child: ListView(
              padding: const EdgeInsets.all(20),
              children: [
                Text(
                  'Riwayat Pemesanan',
                  style: GoogleFonts.poppins(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 8),

                Text(
                  'Pantau seluruh pesanan penitipan kucingmu.',
                  style: GoogleFonts.poppins(
                    fontSize: 13,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 24),

                ...bookingController.bookings.map(
                  (booking) => bookingCard(context, booking),
                ),
              ],
            ),
          );
        }),
      ),
    );
  }
}
