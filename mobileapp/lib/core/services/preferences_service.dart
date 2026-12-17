import '../storage/local_storage.dart';

/// Shared local preferences service for theme/text scale and UI collapse state.
class PreferencesService {
  static const String _fontScaleKey = 'font_scale';
  static const String _homeSummaryKey = 'azra_home_stats_collapsed';

  Future<String?> getFontScale() => LocalStorage.getString(_fontScaleKey);

  Future<void> setFontScale(String scale) => LocalStorage.setString(_fontScaleKey, scale);

  Future<bool> isSummaryCollapsed([String key = _homeSummaryKey]) async {
    return (await LocalStorage.getString(key)) == '1';
  }

  Future<void> setSummaryCollapsed(bool collapsed, [String key = _homeSummaryKey]) {
    return LocalStorage.setString(key, collapsed ? '1' : '0');
  }
}
