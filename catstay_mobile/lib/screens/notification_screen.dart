import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';

import '../theme/app_theme.dart';
import '../controllers/notification_controller.dart';

class NotificationScreen extends StatefulWidget {
  const NotificationScreen({super.key});
  @override
  State<NotificationScreen> createState() => _NotificationScreenState();
}

class _NotificationScreenState extends State<NotificationScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) Get.find<NotificationController>().loadNotifications();
    });
  }

  // Format tanggal dan waktu
  String formatDate(DateTime? date) {
    if (date == null) return '-';
    return DateFormat('dd/MM/yyyy - HH:mm').format(date);
  }

  // Card notifikasi
  Widget notificationCard(Map<String, dynamic> item, VoidCallback onTap) {
    final bool isRead = item['isRead'] == true;

    return Card(
      color: isRead ? Colors.white : AppTheme.peach,
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 14),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: AppTheme.border),
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: AppTheme.background,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.notifications_outlined,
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
                      item['title'].toString(),
                      style: GoogleFonts.poppins(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.brown,
                      ),
                    ),

                    const SizedBox(height: 6),

                    Text(
                      item['message'].toString(),
                      style: GoogleFonts.poppins(
                        fontSize: 12,
                        color: AppTheme.brown,
                        height: 1.5,
                      ),
                    ),

                    const SizedBox(height: 10),

                    Text(
                      formatDate(item['date']),
                      style: GoogleFonts.poppins(
                        fontSize: 10,
                        color: AppTheme.brown,
                      ),
                    ),
                  ],
                ),
              ),

              if (!isRead)
                Container(
                  width: 9,
                  height: 9,
                  margin: const EdgeInsets.only(left: 8, top: 5),
                  decoration: const BoxDecoration(
                    color: AppTheme.primary,
                    shape: BoxShape.circle,
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  // Tampilan jika belum ada notifikasi
  Widget emptyNotification() {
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
                Icons.notifications_none,
                color: AppTheme.primary,
                size: 55,
              ),
            ),

            const SizedBox(height: 24),

            Text(
              'Belum Ada Notifikasi',
              style: GoogleFonts.poppins(
                fontSize: 20,
                fontWeight: FontWeight.w600,
                color: AppTheme.brown,
              ),
            ),

            const SizedBox(height: 10),

            Text(
              'Informasi terbaru mengenai pesanan '
              'dan kondisi kucingmu akan muncul di sini.',
              textAlign: TextAlign.center,
              style: GoogleFonts.poppins(fontSize: 13, color: AppTheme.brown),
            ),
          ],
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

      appBar: AppBar(
        centerTitle: true,
        surfaceTintColor: Colors.transparent,
        title: Text(
          'Notifikasi',
          style: GoogleFonts.poppins(
            fontSize: 18,
            fontWeight: FontWeight.w600,
            color: AppTheme.brown,
          ),
        ),

        actions: [
          IconButton(
            tooltip: 'Tandai semua telah dibaca',
            onPressed: () {
              notificationController.markAllAsRead();
            },
            icon: const Icon(Icons.done_all, color: AppTheme.primary),
          ),
        ],
      ),

      body: SafeArea(
        child: Obx(() {
          if (notificationController.loading.value) {
            return const Center(child: CircularProgressIndicator());
          }
          if (notificationController.error.value.isNotEmpty) {
            return Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(notificationController.error.value),
                  TextButton(
                    onPressed: notificationController.loadNotifications,
                    child: const Text('Coba lagi'),
                  ),
                ],
              ),
            );
          }
          if (notificationController.notifications.isEmpty) {
            return RefreshIndicator(
              onRefresh: notificationController.loadNotifications,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                children: [SizedBox(height: 400, child: emptyNotification())],
              ),
            );
          }

          return RefreshIndicator(
            onRefresh: notificationController.loadNotifications,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(20),
              children: [
                Text(
                  'Notifikasi Terbaru',
                  style: GoogleFonts.poppins(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 8),

                Text(
                  '${notificationController.unreadCount} '
                  'notifikasi belum dibaca',
                  style: GoogleFonts.poppins(
                    fontSize: 13,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 24),

                ...List.generate(
                  notificationController.notifications.length,
                  (index) => notificationCard(
                    notificationController.notifications[index],
                    () {
                      notificationController.markAsRead(index);
                    },
                  ),
                ),
              ],
            ),
          );
        }),
      ),
    );
  }
}
