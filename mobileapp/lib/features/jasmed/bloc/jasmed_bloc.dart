import '../../../core/bloc/base_cubit.dart';
import '../models/jasmed_models.dart';
import '../services/jasmed_service.dart';

class JasmedState {
  final bool loading;
  final String status;
  final JasmedListResponse? data;
  final String? error;

  const JasmedState({
    this.loading = true,
    this.status = '',
    this.data,
    this.error,
  });
}

class JasmedCubit extends BaseCubit<JasmedState> {
  final JasmedService service;

  JasmedCubit(this.service) : super(const JasmedState());

  Future<void> load({String? status}) async {
    final nextStatus = status ?? state.status;
    emit(JasmedState(loading: true, status: nextStatus, data: state.data));
    try {
      final res = await service.fetchJasmed(status: nextStatus);
      emit(JasmedState(loading: false, status: nextStatus, data: res));
    } catch (e) {
      emit(JasmedState(loading: false, status: nextStatus, data: state.data, error: e.toString()));
    }
  }
}
