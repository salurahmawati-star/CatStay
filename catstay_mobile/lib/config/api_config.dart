class ApiConfig {
  ApiConfig._();

  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8003/api',
  );

  static const String healthUrl = String.fromEnvironment(
    'API_HEALTH_URL',
    defaultValue: 'http://10.0.2.2:8003/health',
  );

  static const Duration timeout = Duration(seconds: 30);
}
