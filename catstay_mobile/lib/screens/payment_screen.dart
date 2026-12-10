
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import '../theme/app_theme.dart';
import '../controllers/booking_controller.dart';
import 'home_screen.dart';
import 'my_bookings_screen.dart';
import '../controllers/notification_controller.dart';

class PaymentScreen extends StatefulWidget {
  final Map<String, Object> room;
  final Map<String, String> cat;
  final DateTime checkIn;
  final DateTime checkOut;
  final int duration;
  final int total;
  final bool grooming;
  final bool extraFood;
  final String notes;

  const PaymentScreen({
    super.key,
    required this.room,
    required this.cat,
    required this.checkIn,
    required this.checkOut,
    required this.duration,
    required this.total,
    required this.grooming,
    required this.extraFood,
    required this.notes,
  });

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  String? selectedMethod;

  String rupiah(int amount) {
    return NumberFormat.currency(
      locale: 'id_ID',
      symbol: 'Rp',
      decimalDigits: 0,
    ).format(amount);
  }

  // Pilihan metode pembayaran
  Widget paymentOption(
      String name,
      String description,
      IconData icon,
      ) {
    final isSelected = selectedMethod == name;

    return GestureDetector(
      onTap: () {
        setState(() {
          selectedMethod = name;
        });
      },
      child: Container(
        margin: const EdgeInsets.only(bottom: 14),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: isSelected
              ? AppTheme.peach
              : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: isSelected
                ? AppTheme.primary
                : AppTheme.border,
            width: isSelected ? 2 : 1,
          ),
        ),
        child: Row(
          children: [
            Container(
              width: 48,
              height: 48,
              decoration: BoxDecoration(
                color: AppTheme.background,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                icon,
                color: AppTheme.primary,
                size: 26,
              ),
            ),

            const SizedBox(width: 14),

            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    name,
                    style: GoogleFonts.poppins(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.brown,
                    ),
                  ),

                  const SizedBox(height: 4),

                  Text(
                    description,
                    style: GoogleFonts.poppins(
                      fontSize: 11,
                      color: AppTheme.brown,
                    ),
                  ),
                ],
              ),
            ),

            Icon(
              isSelected
                  ? Icons.radio_button_checked
                  : Icons.radio_button_unchecked,
              color: AppTheme.primary,
            ),
          ],
        ),
      ),
    );
  }

  // Konfirmasi pembayaran sementara
  void confirmPayment() {
    if (selectedMethod == null) {
      Get.snackbar(
        'Perhatian',
        'Silakan pilih metode pembayaran.',
        backgroundColor: AppTheme.peach,
        colorText: AppTheme.brown,
        snackPosition: SnackPosition.TOP,
      );
      return;
    }

    Get.defaultDialog(
      title: 'Konfirmasi Pemesanan',
      titleStyle: GoogleFonts.poppins(
        fontSize: 18,
        fontWeight: FontWeight.w600,
        color: AppTheme.brown,
      ),
      backgroundColor: AppTheme.background,
      content: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          children: [
            const Icon(
              Icons.receipt_long_outlined,
              size: 55,
              color: AppTheme.primary,
            ),

            const SizedBox(height: 16),

            Text(
              'Metode Pembayaran',
              style: GoogleFonts.poppins(
                fontSize: 13,
                color: AppTheme.brown,
              ),
            ),

            Text(
              selectedMethod!,
              style: GoogleFonts.poppins(
                fontSize: 16,
                fontWeight: FontWeight.w600,
                color: AppTheme.brown,
              ),
            ),

            const SizedBox(height: 12),

            Text(
              rupiah(widget.total),
              style: GoogleFonts.poppins(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: AppTheme.primary,
              ),
            ),

            const SizedBox(height: 12),

            Text(
              'Ini merupakan simulasi pemesanan. '
                  'Belum ada transaksi pembayaran sebenarnya.',
              textAlign: TextAlign.center,
              style: GoogleFonts.poppins(
                fontSize: 12,
                color: AppTheme.brown,
              ),
            ),
          ],
        ),
      ),
      textConfirm: 'Konfirmasi',
      textCancel: 'Batal',
      confirmTextColor: Colors.white,
      cancelTextColor: AppTheme.primary,
      buttonColor: AppTheme.primary,

      onConfirm: () {
        final bookingController =
        Get.isRegistered<BookingController>()
            ? Get.find<BookingController>()
            : Get.put(
          BookingController(),
          permanent: true,
        );

        // Menyimpan data pesanan
        bookingController.addBooking({
          'id': 'CS-${DateTime.now().millisecondsSinceEpoch}',
          'roomName': widget.room['name'],
          'roomIcon': widget.room['icon'],
          'catName': widget.cat['name'],
          'catBreed': widget.cat['breed'],
          'checkIn': widget.checkIn,
          'checkOut': widget.checkOut,
          'duration': widget.duration,
          'grooming': widget.grooming,
          'extraFood': widget.extraFood,
          'notes': widget.notes,
          'total': widget.total,
          'paymentMethod': selectedMethod!,
          'status': 'Menunggu Konfirmasi',
        });


        final notificationController =
        Get.isRegistered<NotificationController>()
            ? Get.find<NotificationController>()
            : Get.put(
          NotificationController(),
          permanent: true,
        );

        notificationController.addNotification(
          'Pesanan Berhasil Dibuat',
          'Pemesanan ${widget.room['name']} untuk '
              '${widget.cat['name']} berhasil dibuat '
              'dan sedang menunggu konfirmasi.',
        );


        // Menutup dialog
        Get.back();

        // Kembali ke Beranda
        Get.offAll(() => const HomeScreen());

        // Membuka halaman Pesanan Saya
        Get.to(() => const MyBookingsScreen());

        Get.snackbar(
          'Berhasil',
          'Pesanan simulasi berhasil dibuat.',
          backgroundColor: AppTheme.peach,
          colorText: AppTheme.brown,
          snackPosition: SnackPosition.TOP,
        );
      },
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
          'Pembayaran',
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
              // Total pembayaran
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Column(
                  children: [
                    const Icon(
                      Icons.account_balance_wallet_outlined,
                      color: AppTheme.primary,
                      size: 40,
                    ),

                    const SizedBox(height: 12),

                    Text(
                      'Total Pembayaran',
                      style: GoogleFonts.poppins(
                        fontSize: 14,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 8),

                    Text(
                      rupiah(widget.total),
                      style: GoogleFonts.poppins(
                        fontSize: 30,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.primary,
                      ),
                    ),

                    const SizedBox(height: 8),

                    Text(
                      '${widget.room['name']} • '
                          '${widget.duration} hari',
                      style: GoogleFonts.poppins(
                        fontSize: 12,
                        color: AppTheme.brown,
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 28),

              Text(
                'Metode Pembayaran',
                style: GoogleFonts.poppins(
                  fontSize: 20,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 8),

              Text(
                'Pilih metode pembayaran yang kamu inginkan.',
                style: GoogleFonts.poppins(
                  fontSize: 13,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 20),

              paymentOption(
                'Transfer Bank',
                'Pembayaran melalui rekening bank',
                Icons.account_balance_outlined,
              ),

              paymentOption(
                'E-Wallet',
                'Pembayaran melalui dompet digital',
                Icons.account_balance_wallet_outlined,
              ),

              paymentOption(
                'Bayar di Tempat',
                'Pembayaran saat mengantar kucing',
                Icons.payments_outlined,
              ),

              const SizedBox(height: 16),

              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppTheme.border,
                  ),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.info_outline,
                      color: AppTheme.primary,
                    ),

                    const SizedBox(width: 12),

                    Expanded(
                      child: Text(
                        'Pembayaran masih dalam tahap simulasi.',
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

      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: SizedBox(
            height: 54,
            child: ElevatedButton(
              onPressed: confirmPayment,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: Text(
                'Konfirmasi Pemesanan',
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
