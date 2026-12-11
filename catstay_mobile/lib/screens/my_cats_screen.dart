import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';

import '../theme/app_theme.dart';
import '../controllers/cat_controller.dart';
import 'add_cat_screen.dart';

class MyCatsScreen extends StatelessWidget {
  const MyCatsScreen({super.key});

  // Pesan sementara
  void showMessage(BuildContext context, String message) {
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message)));
  }

  // Card data kucing
  Widget catCard(BuildContext context, Map<String, String> cat) {
    return Card(
      color: Colors.white,
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 14),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: AppTheme.border),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            // Foto kucing sementara
            Container(
              width: 80,
              height: 85,
              decoration: BoxDecoration(
                color: AppTheme.peach,
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(Icons.pets, color: AppTheme.primary, size: 38),
            ),

            const SizedBox(width: 14),

            // Informasi kucing
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    cat['name']!,
                    style: GoogleFonts.poppins(
                      fontSize: 17,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.brown,
                    ),
                  ),

                  const SizedBox(height: 4),

                  Text(
                    cat['breed']!,
                    style: GoogleFonts.poppins(
                      fontSize: 13,
                      color: AppTheme.brown,
                    ),
                  ),

                  const SizedBox(height: 4),

                  Text(
                    '${cat['age']} • ${cat['gender']}',
                    style: GoogleFonts.poppins(
                      fontSize: 12,
                      color: AppTheme.brown,
                    ),
                  ),
                ],
              ),
            ),

            // Tombol edit
            IconButton(
              onPressed: () {
                Get.to(() => AddCatScreen(cat: cat));
              },
              icon: const Icon(Icons.edit_outlined, color: AppTheme.primary),
            ),
            IconButton(
              icon: const Icon(Icons.delete_outline, color: AppTheme.primary),
              onPressed: () async {
                final confirmed = await Get.dialog<bool>(
                  AlertDialog(
                    title: const Text('Hapus kucing?'),
                    content: Text(cat['name'] ?? ''),
                    actions: [
                      TextButton(
                        onPressed: () => Get.back(result: false),
                        child: const Text('Batal'),
                      ),
                      TextButton(
                        onPressed: () => Get.back(result: true),
                        child: const Text('Hapus'),
                      ),
                    ],
                  ),
                );
                if (confirmed != true) return;
                try {
                  await Get.find<CatController>().deleteCat(cat['id']!);
                } catch (e) {
                  Get.snackbar('Gagal', e.toString());
                }
              },
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    // Menghubungkan CatController dengan halaman
    final catController = Get.isRegistered<CatController>()
        ? Get.find<CatController>()
        : Get.put(CatController(), permanent: true);

    return Scaffold(
      backgroundColor: AppTheme.background,

      appBar: AppBar(
        centerTitle: true,
        surfaceTintColor: Colors.transparent,
        title: Text(
          'Kucing Saya',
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
                'Kucing Kesayanganmu',
                style: GoogleFonts.poppins(
                  fontSize: 22,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 8),

              Text(
                'Kelola data kucingmu sebelum melakukan pemesanan.',
                style: GoogleFonts.poppins(fontSize: 13, color: AppTheme.brown),
              ),

              const SizedBox(height: 24),

              // Menampilkan daftar kucing secara dinamis
              Obx(() {
                if (catController.loading.value) {
                  return const Center(child: CircularProgressIndicator());
                }
                if (catController.error.value.isNotEmpty) {
                  return Column(
                    children: [
                      Text(catController.error.value),
                      TextButton(
                        onPressed: catController.loadCats,
                        child: const Text('Coba lagi'),
                      ),
                    ],
                  );
                }
                if (catController.cats.isEmpty) {
                  return const Text('Belum ada data kucing.');
                }
                return Column(
                  children: catController.cats
                      .map((cat) => catCard(context, cat))
                      .toList(),
                );
              }),

              const SizedBox(height: 10),

              // Tombol tambah kucing
              SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton.icon(
                  onPressed: () {
                    Get.to(() => const AddCatScreen());
                  },
                  icon: const Icon(Icons.add),
                  label: Text(
                    'Tambah Kucing',
                    style: GoogleFonts.poppins(
                      fontSize: 14,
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
            ],
          ),
        ),
      ),
    );
  }
}
