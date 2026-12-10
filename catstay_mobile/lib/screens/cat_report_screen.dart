
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import '../theme/app_theme.dart';

class CatReportScreen extends StatelessWidget {
  final Map<String, dynamic> booking;

  const CatReportScreen({
    super.key,
    required this.booking,
  });

  // Informasi kondisi kucing
  Widget conditionItem(
      IconData icon,
      String title,
      String description,
      ) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        children: [
          Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(
              color: AppTheme.peach,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(
              icon,
              color: AppTheme.primary,
              size: 24,
            ),
          ),

          const SizedBox(width: 14),

          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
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
                    fontSize: 12,
                    color: AppTheme.brown,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // Card laporan
  Widget reportCard(Map<String, dynamic> report) {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 18),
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
        children: [
          Row(
            children: [
              const Icon(
                Icons.calendar_today_outlined,
                color: AppTheme.primary,
                size: 20,
              ),

              const SizedBox(width: 10),

              Expanded(
                child: Text(
                  report['date'].toString(),
                  style: GoogleFonts.poppins(
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.brown,
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 12),

          const Divider(color: AppTheme.border),

          conditionItem(
            Icons.favorite_border,
            'Kondisi Kesehatan',
            report['health'].toString(),
          ),

          conditionItem(
            Icons.restaurant_outlined,
            'Pola Makan',
            report['food'].toString(),
          ),

          conditionItem(
            Icons.water_drop_outlined,
            'Minum',
            report['drink'].toString(),
          ),

          conditionItem(
            Icons.pets,
            'Aktivitas',
            report['activity'].toString(),
          ),

          conditionItem(
            Icons.cleaning_services_outlined,
            'Kebersihan',
            report['cleanliness'].toString(),
          ),

          const Divider(color: AppTheme.border),

          const SizedBox(height: 10),

          Text(
            'Catatan Petugas',
            style: GoogleFonts.poppins(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: AppTheme.brown,
            ),
          ),

          const SizedBox(height: 8),

          Text(
            report['notes'].toString(),
            style: GoogleFonts.poppins(
              fontSize: 13,
              color: AppTheme.brown,
              height: 1.6,
            ),
          ),
        ],
      ),
    );
  }

  // Tampilan jika laporan belum tersedia
  Widget emptyReport() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: AppTheme.border,
        ),
      ),
      child: Column(
        children: [
          Container(
            width: 90,
            height: 90,
            decoration: const BoxDecoration(
              color: AppTheme.peach,
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.assignment_outlined,
              color: AppTheme.primary,
              size: 45,
            ),
          ),

          const SizedBox(height: 18),

          Text(
            'Belum Ada Laporan',
            style: GoogleFonts.poppins(
              fontSize: 18,
              fontWeight: FontWeight.w600,
              color: AppTheme.brown,
            ),
          ),

          const SizedBox(height: 10),

          Text(
            'Laporan kondisi kucing akan tersedia '
                'setelah penitipan berlangsung dan '
                'petugas mengirimkan laporan.',
            textAlign: TextAlign.center,
            style: GoogleFonts.poppins(
              fontSize: 13,
              color: AppTheme.brown,
              height: 1.6,
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final reports = List<Map<String, dynamic>>.from(
      booking['reports'] ?? [],
    );

    return Scaffold(
      backgroundColor: AppTheme.background,

      appBar: AppBar(
        centerTitle: true,
        surfaceTintColor: Colors.transparent,
        title: Text(
          'Laporan Kondisi Kucing',
          style: GoogleFonts.poppins(
            fontSize: 17,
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
              // Informasi kucing
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 75,
                      height: 75,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: const Icon(
                        Icons.pets,
                        color: AppTheme.primary,
                        size: 38,
                      ),
                    ),

                    const SizedBox(width: 16),

                    Expanded(
                      child: Column(
                        crossAxisAlignment:
                        CrossAxisAlignment.start,
                        children: [
                          Text(
                            booking['catName'] ?? '-',
                            style: GoogleFonts.poppins(
                              fontSize: 22,
                              fontWeight: FontWeight.bold,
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

                          const SizedBox(height: 5),

                          Text(
                            booking['roomName'] ?? '-',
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
              ),

              const SizedBox(height: 24),

              Text(
                'Laporan Harian',
                style: GoogleFonts.poppins(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 8),

              Text(
                'Pantau kondisi kucing kesayanganmu '
                    'selama berada di CatStay.',
                style: GoogleFonts.poppins(
                  fontSize: 13,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 22),

              if (reports.isEmpty)
                emptyReport()
              else
                ...reports.map(
                      (report) => reportCard(report),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
