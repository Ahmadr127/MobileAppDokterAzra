import '../../../core/bloc/base_cubit.dart';
import '../../../core/network/api_client.dart';
import '../../../core/services/preferences_service.dart';
import '../models/app_models.dart';
import '../services/auth_service.dart';

class AuthState {
  final bool bootstrapping;
  final bool loading;
  final UserProfile? user;
  final String fontScale;
  final String? errorMessage;

  const AuthState({
    this.bootstrapping = true,
    this.loading = false,
    this.user,
    this.fontScale = 'normal',
    this.errorMessage,
  });

  AuthState copyWith({
    bool? bootstrapping,
    bool? loading,
    UserProfile? user,
    bool clearUser = false,
    String? fontScale,
    String? errorMessage,
    bool clearError = false,
  }) {
    return AuthState(
      bootstrapping: bootstrapping ?? this.bootstrapping,
      loading: loading ?? this.loading,
      user: clearUser ? null : (user ?? this.user),
      fontScale: fontScale ?? this.fontScale,
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
    );
  }
}

class AuthCubit extends BaseCubit<AuthState> {
  final ApiClient api;
  final AuthService _authService;
  final PreferencesService _prefs;

  AuthCubit({
    required this.api,
    AuthService? authService,
    PreferencesService? prefs,
  })  : _authService = authService ?? AuthService(api),
        _prefs = prefs ?? PreferencesService(),
        super(const AuthState());

  Future<void> bootstrap({bool skipAutoRestore = false}) async {
    if (skipAutoRestore) {
      emit(state.copyWith(bootstrapping: false));
      return;
    }

    await api.init();
    final savedScale = await _prefs.getFontScale();
    var nextScale = (savedScale != null && savedScale.isNotEmpty) ? savedScale : 'normal';
    UserProfile? restoredUser;

    if (api.hasToken) {
      try {
        restoredUser = await _authService.fetchCurrentUser();
        if (savedScale == null || savedScale.isEmpty) {
          nextScale = restoredUser.fontScale;
        }
      } catch (_) {
        await api.clearToken();
      }
    }

    emit(
      state.copyWith(
        bootstrapping: false,
        user: restoredUser,
        clearUser: restoredUser == null,
        fontScale: nextScale,
      ),
    );
  }

  Future<void> setAuthenticatedUser(UserProfile user) async {
    final savedScale = await _prefs.getFontScale();
    final nextScale = (savedScale != null && savedScale.isNotEmpty) ? savedScale : user.fontScale;
    emit(state.copyWith(user: user, fontScale: nextScale, clearError: true));
  }

  void updateFontScale(String scale) {
    _prefs.setFontScale(scale);
    emit(state.copyWith(fontScale: scale));
  }

  Future<void> logout() async {
    await _authService.logout();
    emit(state.copyWith(clearUser: true, fontScale: 'normal', clearError: true));
  }
}
