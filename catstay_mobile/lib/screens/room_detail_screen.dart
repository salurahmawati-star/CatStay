
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../theme/app_theme.dart';
import 'package:get/get.dart';
import 'booking_screen.dart';

class RoomDetailScreen extends StatelessWidget {
  final Map<String, Object> room;

  const RoomDetailScreen({
    super.key,
    required this.room,
  });

  // Fasilitas berdasarkan jenis kamar
  List<String> get facilities {
    final name = room['name'];

    if (name == 'VIP Room') {
      return [
        'Ruangan privat dan luas',
        'Tempat tidur premium',
        'Tempat makan dan minum',
        'Pendingin ruangan',
        'Pembersihan kamar rutin',
        'Area bermain kucing',
      ];
    }

    if (name == 'Deluxe Room') {
      return [
        'Ruangan lebih luas',
        'Tempat tidur kucing',
        'Tempat makan dan minum',
        'Pendingin ruangan',
        'Pembersihan kamar rutin',
      ];
    }

    return [
      'Tempat tidur kucing',
      'Tempat makan dan minum',
      'Pembersihan kamar rutin',
      'Ventilasi udara',
    ];
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.background,

      appBar: AppBar(
        backgroundColor: AppTheme.background,
        surfaceTintColor: Colors.transparent,
        centerTitle: true,
        title: Text(
          'Detail Kamar',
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
              // Gambar kamar sementara
              Container(
                width: double.infinity,
                height: 220,
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Icon(
                  room['icon'] as IconData,
                  size: 100,
                  color: AppTheme.primary,
                ),
              ),

              const SizedBox(height: 24),

              // Nama kamar
              Text(
                room['name'] as String,
                style: GoogleFonts.poppins(
                  fontSize: 26,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 8),

              // Harga kamar
              Text.rich(
                TextSpan(
                  children: [
                    TextSpan(
                      text: room['price'] as String,
                      style: GoogleFonts.poppins(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                        color: AppTheme.primary,
                      ),
                    ),
                    TextSpan(
                      text: ' /hari',
                      style: GoogleFonts.poppins(
                        fontSize: 13,
                        color: AppTheme.brown,
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 20),

              const Divider(color: AppTheme.border),

              const SizedBox(height: 16),

              // Deskripsi kamar
              Text(
                'Deskripsi Kamar',
                style: GoogleFonts.poppins(
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 10),

              Text(
                room['description'] as String,
                style: GoogleFonts.poppins(
                  fontSize: 14,
                  height: 1.7,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 24),

              // Fasilitas kamar
              Text(
                'Fasilitas Kamar',
                style: GoogleFonts.poppins(
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 14),

              ...facilities.map(
                    (facility) => Padding(
                  padding: const EdgeInsets.only(bottom: 14),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(9),
                        decoration: BoxDecoration(
                          color: AppTheme.peach,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: const Icon(
                          Icons.check_circle_outline,
                          color: AppTheme.primary,
                          size: 22,
                        ),
                      ),

                      const SizedBox(width: 12),

                      Expanded(
                        child: Text(
                          facility,
                          style: GoogleFonts.poppins(
                            fontSize: 14,
                            color: AppTheme.brown,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),

      // Tombol pemesanan
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: SizedBox(
            height: 54,
            child: ElevatedButton(
              onPressed: () {
                Get.to(() => BookingScreen(room: room));
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primary,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
              ),
              child: Text(
                'Pesan Sekarang',
                style: GoogleFonts.poppins(
                  fontSize: 16,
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
