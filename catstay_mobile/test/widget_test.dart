import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:get/get.dart';

import 'package:catstay_mobile/main.dart';
import 'package:catstay_mobile/controllers/auth_controller.dart';
import 'package:catstay_mobile/services/storage_service.dart';
import 'package:catstay_mobile/screens/splash_screen.dart';
import 'package:catstay_mobile/screens/login_screen.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    Get.testMode = true;

    // Simulasi penyimpanan tanpa token login
    FlutterSecureStorage.setMockInitialValues({});

    Get.put(AuthController(), permanent: true);
  });

  tearDown(() {
    Get.reset();
    Get.testMode = false;
  });

  // ==========================================
  // TEST 1 - PENYIMPANAN TOKEN
  // ==========================================

  test('Token dapat disimpan dan dihapus', () async {
    expect(await StorageService.hasToken(), isFalse);

    await StorageService.saveToken('token-pengujian');

    expect(await StorageService.hasToken(), isTrue);

    expect(await StorageService.getToken(), 'token-pengujian');

    await StorageService.deleteToken();

    expect(await StorageService.hasToken(), isFalse);
  });

  // ==========================================
  // TEST 2 - PEMERIKSAAN SESI TANPA TOKEN
  // ==========================================

  test('Sesi tanpa token dianggap belum login', () async {
    final auth = Get.find<AuthController>();

    final result = await auth.checkSession();

    expect(result, isFalse);
    expect(auth.isLoggedIn.value, isFalse);
    expect(auth.user, isEmpty);
  });

  // ==========================================
  // TEST 3 - SPLASH SCREEN DAN NAVIGASI LOGIN
  // ==========================================

  testWidgets('CatStay menampilkan Splash Screen lalu Login Screen', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(const CatStayApp());

    expect(find.byType(SplashScreen), findsOneWidget);

    expect(find.text('CatStay'), findsOneWidget);

    // Menjalankan timer Splash Screen
    await tester.pump(const Duration(seconds: 2));

    // Menyelesaikan pemeriksaan sesi
    await tester.pump();

    // Menyelesaikan animasi navigasi
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(find.byType(SplashScreen), findsNothing);

    await tester.pumpWidget(const SizedBox.shrink());
    await tester.pumpAndSettle();
  });
}
