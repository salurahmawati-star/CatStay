import 'package:get/get.dart';

import '../services/api_service.dart';

class CatController extends GetxController {
  final cats = <Map<String, String>>[].obs;
  final loading = false.obs;
  final error = ''.obs;
  @override
  void onInit() {
    super.onInit();
    loadCats();
  }

  Future<void> loadCats() async {
    if (loading.value) return;
    loading.value = true;
    error.value = '';
    try {
      final response = await ApiService.get('/cats');
      cats.assignAll(
        (response['data'] as List).map(
          (raw) => (raw as Map).map(
            (k, v) => MapEntry(k.toString(), v?.toString() ?? ''),
          ),
        ),
      );
    } catch (e) {
      cats.clear();
      error.value = e.toString();
    } finally {
      loading.value = false;
    }
  }

  Future<String> saveCat(Map<String, String> cat, {String? id}) async {
    final response = id == null
        ? await ApiService.post('/cats', cat)
        : await ApiService.put('/cats/$id', cat);
    final raw = response['data'] as Map;
    final item = raw.map((k, v) => MapEntry(k.toString(), v?.toString() ?? ''));
    final index = cats.indexWhere((c) => c['id'] == item['id']);
    if (index < 0) {
      cats.add(item);
    } else {
      cats[index] = item;
    }
    return item['id']!;
  }

  Future<void> deleteCat(String id) async {
    await ApiService.delete('/cats/$id');
    cats.removeWhere((c) => c['id'] == id);
  }
}
