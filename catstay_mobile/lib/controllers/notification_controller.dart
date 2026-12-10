
import 'package:get/get.dart';

class NotificationController extends GetxController {
  final notifications = <Map<String, dynamic>>[].obs;

  // Jumlah notifikasi belum dibaca
  int get unreadCount {
    return notifications.where(
          (item) => item['isRead'] == false,
    ).length;
  }

  // Menambahkan notifikasi
  void addNotification(String title, String message) {
    notifications.insert(0, {
      'title': title,
      'message': message,
      'date': DateTime.now(),
      'isRead': false,
    });
  }

  // Menandai satu notifikasi telah dibaca
  void markAsRead(int index) {
    notifications[index]['isRead'] = true;
    notifications.refresh();
  }

  // Menandai seluruh notifikasi telah dibaca
  void markAllAsRead() {
    for (final item in notifications) {
      item['isRead'] = true;
    }

    notifications.refresh();
  }
}
