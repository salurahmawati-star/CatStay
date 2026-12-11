import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';

import '../theme/app_theme.dart';
import 'home_screen.dart';
import 'my_bookings_screen.dart';
import '../services/api_service.dart';

class PaymentScreen extends StatefulWidget {
  final Map<String, Object> room;
  final int duration;
  final int total;
  final Map<String, dynamic> request;
  const PaymentScreen({
    super.key,
    required this.room,
    required this.duration,
    required this.total,
    required this.request,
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
  Widget paymentOption(String name, String description, IconData icon) {
    final isSelected = selectedMethod == name;

    return GestureDetector(
      onTap: busy || uncertain
          ? null
          : () {
              setState(() {
                selectedMethod = name;
              });
            },
      child: Container(
        margin: const EdgeInsets.only(bottom: 14),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: isSelected ? AppTheme.peach : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: isSelected ? AppTheme.primary : AppTheme.border,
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
              child: Icon(icon, color: AppTheme.primary, size: 26),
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

  bool busy = false;
  int? bookingId;
  bool uncertain = false;
  Future<void> confirmPayment() async {
    if (busy || uncertain) return;
    if (selectedMethod == null) {
      Get.snackbar('Perhatian', 'Pilih metode pembayaran.');
      return;
    }
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Konfirmasi Pemesanan'),
        content: Text('Buat pesanan dengan total ${rupiah(widget.total)}?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Konfirmasi'),
          ),
        ],
      ),
    );
    if (!mounted || confirmed != true || busy) return;
    setState(() => busy = true);
    try {
      if (bookingId == null) {
        final response = await ApiService.post('/bookings', widget.request);
        final booking = response['data'] as Map;
        bookingId = booking['id'] as int;
        if (booking['total_price'] != widget.total) {
          throw ApiException(
            'Harga berubah. Periksa pesanan sebelum membayar.',
          );
        }
      }
      final method = {
        'Transfer Bank': 'bank_transfer',
        'E-Wallet': 'e_wallet',
        'Bayar di Tempat': 'cash',
      }[selectedMethod]!;
      await ApiService.post('/bookings/$bookingId/payment', {
        'payment_method': method,
      });
      if (!mounted) return;
      Get.offAll(() => const HomeScreen());
      Get.to(() => const MyBookingsScreen());
      Get.snackbar(
        'Berhasil',
        'Pesanan tersimpan. Pembayaran menunggu verifikasi.',
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => uncertain = true);
      Get.snackbar(
        'Periksa pesanan',
        '$e. Buka Pesanan Saya sebelum mencoba lagi.',
      );
    } finally {
      if (mounted) setState(() => busy = false);
    }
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
                style: GoogleFonts.poppins(fontSize: 13, color: AppTheme.brown),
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
                  border: Border.all(color: AppTheme.border),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.info_outline, color: AppTheme.primary),

                    const SizedBox(width: 12),

                    Expanded(
                      child: Text(
                        'Pembayaran dicatat dan diverifikasi petugas. Bukti transfer dapat diunggah dari detail pesanan.',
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
              onPressed: busy
                  ? null
                  : uncertain
                  ? () {
                      Get.offAll(() => const HomeScreen());
                      Get.to(() => const MyBookingsScreen());
                    }
                  : confirmPayment,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: Text(
                busy
                    ? 'Memproses...'
                    : uncertain
                    ? 'Periksa Pesanan Saya'
                    : 'Konfirmasi Pemesanan',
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
