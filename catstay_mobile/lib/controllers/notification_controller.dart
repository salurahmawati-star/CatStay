import 'package:get/get.dart';

import '../services/api_service.dart';
import '../services/storage_service.dart';

class NotificationController extends GetxController {
  final notifications = <Map<String, dynamic>>[].obs;
  final loading = false.obs;
  final error = ''.obs;
  int get unreadCount =>
      notifications.where((item) => item['isRead'] == false).length;

  @override
  void onInit() {
    super.onInit();
    loadNotifications();
  }

  Future<void> loadNotifications() async {
    if (loading.value || isClosed) return;
    loading.value = true;
    error.value = '';
    try {
      final token = await StorageService.getToken();
      final response = await ApiService.get('/notifications');
      if (isClosed || token != await StorageService.getToken()) return;
      notifications.assignAll(
        (response['data'] as List).map((raw) {
          final item = Map<String, dynamic>.from(raw as Map);
          return <String, dynamic>{
            ...item,
            'isRead': item['is_read'] == true || item['is_read'] == 1,
            'date': DateTime.tryParse(item['created_at'].toString())?.toLocal(),
          };
        }),
      );
    } catch (e) {
      if (!isClosed) {
        notifications.clear();
        error.value = e.toString();
      }
    } finally {
      if (!isClosed) loading.value = false;
    }
  }

  // Compatibility with older screens: notifications are created by Laravel.
  void addNotification(String title, String message) {
    loadNotifications();
  }

  Future<void> markAsRead(int index) async {
    if (loading.value || index >= notifications.length || index < 0) return;
    final item = notifications[index];
    if (item['isRead'] == true) return;
    await updateRead('/notifications/${item['id']}/read');
  }

  Future<void> markAllAsRead() async {
    if (loading.value || unreadCount == 0) return;
    await updateRead('/notifications/read-all');
  }

  Future<void> updateRead(String path) async {
    loading.value = true;
    try {
      await ApiService.put(path, {});
    } catch (e) {
      if (!isClosed) Get.snackbar('Gagal', e.toString());
    } finally {
      if (!isClosed) loading.value = false;
    }
    if (!isClosed) await loadNotifications();
  }
}
