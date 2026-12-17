import 'package:flutter/foundation.dart';

/// Lightweight state management base class (Cubit-style) built on [ChangeNotifier].
abstract class BaseCubit<S> extends ChangeNotifier {
  S _state;
  bool _disposed = false;

  BaseCubit(this._state);

  S get state => _state;
  bool get isDisposed => _disposed;

  @protected
  void emit(S nextState) {
    if (_disposed) return;
    _state = nextState;
    notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }
}
