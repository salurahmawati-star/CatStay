import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';

import '../theme/app_theme.dart';
import '../services/api_service.dart';

import 'package:intl/intl.dart';

import 'room_detail_screen.dart';
import 'my_cats_screen.dart';
import 'my_bookings_screen.dart';
import 'notification_screen.dart';
import '../controllers/notification_controller.dart';
import 'profile_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  late Future<List<Map<String, Object>>> rooms = loadRooms();
  Future<List<Map<String, Object>>> loadRooms() async {
    final response = await ApiService.get('/rooms', authenticated: false);
    return (response['data'] as List).map((raw) {
      final r = Map<String, dynamic>.from(raw as Map);
      final name = r['name'].toString();
      return <String, Object>{
        'id': r['id'] as int,
        'name': name,
        'description': r['description']?.toString() ?? '',
        'price': NumberFormat.currency(
          locale: 'id_ID',
          symbol: 'Rp',
          decimalDigits: 0,
        ).format(r['price_per_day']),
        'price_per_day': r['price_per_day'] as int,
        'facilities': (r['facilities'] as List? ?? [])
            .map((e) => e.toString())
            .toList(),
        'icon': name.contains('VIP')
            ? Icons.star_outline
            : name.contains('Deluxe')
            ? Icons.weekend_outlined
            : Icons.home_outlined,
      };
    }).toList();
  }

  // Pesan untuk fitur yang belum tersedia
  void showMessage(BuildContext context, String message) {
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message)));
  }

  // Card kamar
  Widget roomCard(BuildContext context, Map<String, Object> room) {
    return Card(
      color: Colors.white,
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 14),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: AppTheme.border),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () {
          Get.to(() => RoomDetailScreen(room: room));
        },
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              Container(
                width: 85,
                height: 90,
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  room['icon'] as IconData,
                  color: AppTheme.primary,
                  size: 40,
                ),
              ),

              const SizedBox(width: 14),

              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      room['name'] as String,
                      style: GoogleFonts.poppins(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 5),

                    Text(
                      room['description'] as String,
                      style: GoogleFonts.poppins(
                        fontSize: 12,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 8),

                    Text.rich(
                      TextSpan(
                        children: [
                          TextSpan(
                            text: room['price'] as String,
                            style: GoogleFonts.poppins(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.primary,
                            ),
                          ),
                          TextSpan(
                            text: ' /hari',
                            style: GoogleFonts.poppins(
                              fontSize: 11,
                              color: AppTheme.brown,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),

              const Icon(Icons.chevron_right, color: AppTheme.primary),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final notificationController = Get.isRegistered<NotificationController>()
        ? Get.find<NotificationController>()
        : Get.put(NotificationController(), permanent: true);
    return Scaffold(
      backgroundColor: AppTheme.background,

      // Header
      appBar: AppBar(
        automaticallyImplyLeading: false,
        backgroundColor: AppTheme.background,
        surfaceTintColor: Colors.transparent,
        title: Row(
          children: [
            Image.asset(
              'assets/images/logo_catstay.png',
              width: 30,
              height: 35,
            ),

            const SizedBox(width: 10),

            Text(
              'CatStay',
              style: GoogleFonts.poppins(
                fontSize: 22,
                fontWeight: FontWeight.bold,
                color: AppTheme.brown,
              ),
            ),
          ],
        ),

        actions: [
          Obx(
            () => IconButton(
              onPressed: () async {
                await Get.to(() => const NotificationScreen());
                if (mounted) await notificationController.loadNotifications();
              },
              icon: Badge(
                isLabelVisible: notificationController.unreadCount > 0,
                label: Text('${notificationController.unreadCount}'),
                backgroundColor: AppTheme.primary,
                child: const Icon(
                  Icons.notifications_outlined,
                  color: AppTheme.brown,
                  size: 28,
                ),
              ),
            ),
          ),
          const SizedBox(width: 10),
        ],
      ),

      // Isi halaman
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Sapaan pengguna
              Text(
                'Halo, Cat Lovers!',
                style: GoogleFonts.poppins(
                  fontSize: 24,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 6),

              Text(
                'Temukan tempat nyaman untuk kucing kesayanganmu.',
                style: GoogleFonts.poppins(fontSize: 13, color: AppTheme.brown),
              ),

              const SizedBox(height: 24),

              // Banner CatStay
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Nyaman, Aman & Terawat',
                            style: GoogleFonts.poppins(
                              fontSize: 19,
                              fontWeight: FontWeight.bold,
                              color: AppTheme.brown,
                            ),
                          ),

                          const SizedBox(height: 8),

                          Text(
                            'Titipkan kucingmu tanpa rasa khawatir.',
                            style: GoogleFonts.poppins(
                              fontSize: 12,
                              color: AppTheme.brown,
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(width: 12),

                    const Icon(Icons.pets, size: 70, color: AppTheme.primary),
                  ],
                ),
              ),

              const SizedBox(height: 28),

              // Judul daftar kamar
              Text(
                'Pilihan Kamar',
                style: GoogleFonts.poppins(
                  fontSize: 20,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 6),

              Text(
                'Pilih kamar yang sesuai dengan kebutuhan kucingmu.',
                style: GoogleFonts.poppins(fontSize: 12, color: AppTheme.brown),
              ),

              const SizedBox(height: 16),

              // Menampilkan daftar kamar
              FutureBuilder<List<Map<String, Object>>>(
                future: rooms,
                builder: (context, snapshot) {
                  if (snapshot.connectionState != ConnectionState.done) {
                    return const Center(child: CircularProgressIndicator());
                  }
                  if (snapshot.hasError) {
                    return Column(
                      children: [
                        Text('${snapshot.error}'),
                        TextButton(
                          onPressed: () => setState(() {
                            rooms = loadRooms();
                          }),
                          child: const Text('Coba lagi'),
                        ),
                      ],
                    );
                  }
                  final data = snapshot.data ?? [];
                  if (data.isEmpty) {
                    return const Text('Belum ada kamar tersedia.');
                  }
                  return Column(
                    children: data
                        .map((room) => roomCard(context, room))
                        .toList(),
                  );
                },
              ),
            ],
          ),
        ),
      ),

      // Navigasi bawah
      bottomNavigationBar: BottomNavigationBar(
        type: BottomNavigationBarType.fixed,
        backgroundColor: Colors.white,
        selectedItemColor: AppTheme.primary,
        unselectedItemColor: AppTheme.brown,
        currentIndex: 0,

        onTap: (index) async {
          if (index == 1) {
            await Get.to(() => const MyCatsScreen());
          } else if (index == 2) {
            await Get.to(() => const MyBookingsScreen());
          } else if (index == 3) {
            await Get.to(() => const ProfileScreen());
          }
          if (mounted) await notificationController.loadNotifications();
        },

        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.home_outlined),
            label: 'Home',
          ),
          BottomNavigationBarItem(icon: Icon(Icons.pets), label: 'Kucing'),
          BottomNavigationBarItem(
            icon: Icon(Icons.receipt_long_outlined),
            label: 'Pesanan',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person_outline),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
