class ApiConfig {
  static const String defaultBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );

  static const String ssoBaseUrl = String.fromEnvironment(
    'SSO_BASE_URL',
    defaultValue: 'https://mainsso.devbyrifai.my.id',
  );

  static const String ssoClientId = String.fromEnvironment(
    'SSO_CLIENT_ID',
    defaultValue: '',
  );

  static const String ssoCallbackScheme = String.fromEnvironment(
    'SSO_CALLBACK_SCHEME',
    defaultValue: 'dokterazra',
  );

  static const String ssoRedirectUri = String.fromEnvironment(
    'SSO_REDIRECT_URI',
    defaultValue: 'dokterazra://sso-callback',
  );
}
