import '../../../core/bloc/base_cubit.dart';
import '../models/beranda_models.dart';
import '../services/beranda_service.dart';

class BerandaState {
  final bool loading;
  final BerandaSummary? data;
  final String? error;

  const BerandaState({
    this.loading = true,
    this.data,
    this.error,
  });
}

class BerandaCubit extends BaseCubit<BerandaState> {
  final BerandaService service;

  BerandaCubit(this.service) : super(const BerandaState());

  Future<void> load() async {
    emit(BerandaState(loading: true, data: state.data));
    try {
      final summary = await service.fetchHome();
      emit(BerandaState(loading: false, data: summary));
    } catch (e) {
      emit(BerandaState(loading: false, data: state.data, error: e.toString()));
    }
  }
}
