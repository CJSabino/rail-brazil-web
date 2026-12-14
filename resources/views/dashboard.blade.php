@extends('layouts.app')

@section('titulo', 'Meu Dashboard')

@section('conteudo')
    @php
        $tz = 'America/Sao_Paulo';
        $totalFrete = $simulacoes->sum('custo_frete');
        $totalKm = $simulacoes->sum('distancia_km');
        $totalCo2 = $simulacoes->sum('economia_co2');
    @endphp

    <style>
        .print-only { display: none; }

        @media print {
            nav, header, footer, .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background: #ffffff !important; }
            .card-resumo, .tabela-wrapper { box-shadow: none !important; }
            table { font-size: 11px; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
            @page { margin: 14mm; }
        }
    </style>

    <div class="max-w-[1200px] mx-auto px-4 mt-8 mb-12 font-sans">

        <!-- Cabeçalho exclusivo da impressão -->
        <div class="print-only mb-6 pb-4 border-b border-slate-300">
            <p class="text-[10px] uppercase tracking-widest text-slate-500">Sistema Inteligente de Análise Ferroviária</p>
            <h1 class="text-2xl font-bold text-slate-900">Relatório de simulações</h1>
            <p class="text-sm text-slate-600 mt-1">
                Usuário: @auth{{ auth()->user()->name }}@else Visitante (Modo Local)@endauth · Emitido em {{ now()->timezone($tz)->format('d/m/Y H:i') }}
            </p>
        </div>

        @guest
            <div class="no-print mb-6 bg-amber-50 border border-amber-200 text-amber-900 px-5 py-4 rounded-xl flex flex-wrap items-center justify-between gap-4">
                <div class="text-sm">
                    <span class="font-bold">Modo visitante:</span>
                    suas simulações ficam salvas apenas neste navegador e isoladas de outros usuários.
                    Crie uma conta gratuita se quiser salvar seu histórico permanentemente.
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('login') }}" class="text-sm font-bold text-slate-700 hover:text-slate-900">Entrar</a>
                    <a href="{{ route('register') }}" class="bg-amber-500 hover:bg-amber-400 text-slate-900 px-4 py-2 rounded-lg text-sm font-bold transition-colors">Criar Conta</a>
                </div>
            </div>
        @endguest

        <div class="mb-8 flex flex-wrap justify-between items-end gap-4 no-print">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">Meu Painel</h1>
                <p class="text-sm text-slate-500 mt-1">Histórico de rotas simuladas no Sistema Inteligente de Análise
                    Ferroviária.</p>
            </div>
            <div class="flex items-center gap-3">
                @auth
                    @if($simulacoes->count() > 0)
                        <button type="button" onclick="window.print()"
                            class="bg-white text-slate-700 font-bold px-5 py-2.5 rounded-lg border border-slate-300 hover:bg-slate-50 transition-colors shadow-sm flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                                </path>
                            </svg>
                            Imprimir
                        </button>
                    @endif
                @else
                    <button type="button" id="guest-btn-print" onclick="window.print()"
                        class="hidden bg-white text-slate-700 font-bold px-5 py-2.5 rounded-lg border border-slate-300 hover:bg-slate-50 transition-colors shadow-sm flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z">
                            </path>
                        </svg>
                        Imprimir
                    </button>
                @endauth
                <a href="{{ route('simulador') }}"
                    class="bg-amber-500 text-slate-900 font-bold px-5 py-2.5 rounded-lg hover:bg-amber-400 transition-colors shadow-sm flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Nova Simulação
                </a>
            </div>
        </div>

        @if(session('sucesso'))
            <div
                class="no-print mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg flex items-center gap-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span class="font-bold text-sm">{{ session('sucesso') }}</span>
            </div>
        @endif

        @auth
            @if($simulacoes->count() > 0)
                <!-- Resumo -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">Simulações salvas</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ $simulacoes->count() }}</p>
                    </div>
                    <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">Frete somado</p>
                        <p class="text-2xl font-black text-amber-600 mt-1">R$ {{ number_format($totalFrete, 2, ',', '.') }}</p>
                    </div>
                    <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">Distância somada</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ number_format($totalKm, 1, ',', '.') }} km</p>
                    </div>
                    <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">CO₂ evitado</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ number_format($totalCo2, 0, '', '.') }} kg</p>
                    </div>
                </div>
            @endif

            <!-- Tabela de Simulações -->
            <div class="tabela-wrapper bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">

                @if($simulacoes->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr
                                    class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase tracking-wider text-slate-500">
                                    <th class="py-4 px-6 font-bold">Data</th>
                                    <th class="py-4 px-6 font-bold">Origem <span class="text-slate-300 mx-1">➔</span> Destino</th>
                                    <th class="py-4 px-6 font-bold">Carga & Volume</th>
                                    <th class="py-4 px-6 font-bold">Distância</th>
                                    <th class="py-4 px-6 font-bold text-right">Custo Estimado</th>
                                    <th class="py-4 px-6 no-print"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">

                                @foreach($simulacoes as $simulacao)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-6 text-slate-500 font-medium whitespace-nowrap">
                                            {{ $simulacao->created_at->timezone($tz)->format('d/m/Y') }}
                                            <span
                                                class="block text-xs text-slate-400">{{ $simulacao->created_at->timezone($tz)->format('H:i') }}</span>
                                        </td>

                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-slate-800">{{ $simulacao->origem }}</span>
                                                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                                </svg>
                                                <span class="font-bold text-slate-800">{{ $simulacao->destino }}</span>
                                            </div>
                                        </td>

                                        <td class="py-4 px-6">
                                            <span class="block font-semibold text-slate-700">{{ $simulacao->mercadoria }}</span>
                                            <span class="text-xs text-slate-500">{{ number_format($simulacao->toneladas, 0, '', '.') }}
                                                Toneladas</span>
                                        </td>

                                        <td class="py-4 px-6 text-slate-600 font-medium whitespace-nowrap">
                                            {{ number_format($simulacao->distancia_km, 1, ',', '.') }} km
                                        </td>

                                        <td class="py-4 px-6 text-right whitespace-nowrap">
                                            <span class="block font-black text-amber-600">R$
                                                {{ number_format($simulacao->custo_frete, 2, ',', '.') }}</span>
                                            @if($simulacao->economia_co2 > 0)
                                                <span class="text-[10px] font-bold text-emerald-500 uppercase tracking-widest mt-0.5 block">
                                                    ↓ {{ number_format($simulacao->economia_co2, 0, '', '.') }} kg CO₂
                                                </span>
                                            @endif
                                        </td>

                                        <!-- BOTÃO DE EXCLUIR -->
                                        <td class="py-4 px-6 text-right no-print">
                                            <form action="{{ route('simulador.excluir', $simulacao->id) }}" method="POST"
                                                onsubmit="return confirm('Tem certeza que deseja excluir esta simulação?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-slate-400 hover:text-red-500 transition-colors p-2 rounded-md hover:bg-red-50"
                                                    title="Excluir Simulação">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>
                            <tfoot>
                                <tr class="bg-slate-50 border-t border-slate-200 text-sm font-bold text-slate-700">
                                    <td class="py-4 px-6" colspan="3">Total ({{ $simulacoes->count() }} simulações)</td>
                                    <td class="py-4 px-6 whitespace-nowrap">{{ number_format($totalKm, 1, ',', '.') }} km</td>
                                    <td class="py-4 px-6 text-right whitespace-nowrap">R$
                                        {{ number_format($totalFrete, 2, ',', '.') }}</td>
                                    <td class="no-print"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    <!-- Estado Vazio (Sem simulações) -->
                    <div class="py-16 px-6 text-center flex flex-col items-center">
                        <div
                            class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center border border-slate-100 mb-4">
                            <svg class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Nenhuma simulação salva</h3>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">Você ainda não salvou nenhuma rota. Acesse o
                            simulador, trace um percurso e clique em "Salvar no Dashboard" para criar o seu histórico.</p>
                        <a href="{{ route('simulador') }}"
                            class="text-sm font-bold text-amber-600 hover:text-amber-700 hover:underline">Ir para o Simulador
                            &rarr;</a>
                    </div>
                @endif

            </div>
        @else
            <!-- Modo Visitante (localStorage) -->
            <div id="guest-resumo" class="hidden grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                    <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">Simulações salvas</p>
                    <p class="text-2xl font-black text-slate-900 mt-1" id="guest-total-count">0</p>
                </div>
                <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                    <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">Frete somado</p>
                    <p class="text-2xl font-black text-amber-600 mt-1" id="guest-total-frete">R$ 0,00</p>
                </div>
                <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                    <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">Distância somada</p>
                    <p class="text-2xl font-black text-slate-900 mt-1" id="guest-total-km">0,0 km</p>
                </div>
                <div class="card-resumo bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                    <p class="text-[10px] uppercase tracking-wider font-bold text-slate-500">CO₂ evitado</p>
                    <p class="text-2xl font-black text-emerald-600 mt-1" id="guest-total-co2">0 kg</p>
                </div>
            </div>

            <div class="tabela-wrapper bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div id="guest-tabela-wrapper" class="hidden overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase tracking-wider text-slate-500">
                                <th class="py-4 px-6 font-bold">Data</th>
                                <th class="py-4 px-6 font-bold">Origem <span class="text-slate-300 mx-1">➔</span> Destino</th>
                                <th class="py-4 px-6 font-bold">Carga & Volume</th>
                                <th class="py-4 px-6 font-bold">Distância</th>
                                <th class="py-4 px-6 font-bold text-right">Custo Estimado</th>
                                <th class="py-4 px-6 no-print"></th>
                            </tr>
                        </thead>
                        <tbody id="guest-tabela-body" class="divide-y divide-slate-100 text-sm"></tbody>
                        <tfoot>
                            <tr class="bg-slate-50 border-t border-slate-200 text-sm font-bold text-slate-700">
                                <td class="py-4 px-6" colspan="3" id="guest-footer-count">Total (0 simulações)</td>
                                <td class="py-4 px-6 whitespace-nowrap" id="guest-footer-km">0,0 km</td>
                                <td class="py-4 px-6 text-right whitespace-nowrap" id="guest-footer-frete">R$ 0,00</td>
                                <td class="no-print"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div id="guest-empty-state" class="py-16 px-6 text-center flex flex-col items-center">
                    <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center border border-slate-100 mb-4">
                        <svg class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                            </path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">Nenhuma simulação salva</h3>
                    <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">Você ainda não salvou nenhuma rota neste navegador. Acesse o simulador, trace um percurso e clique em "Salvar no Dashboard".</p>
                    <a href="{{ route('simulador') }}"
                        class="text-sm font-bold text-amber-600 hover:text-amber-700 hover:underline">Ir para o Simulador &rarr;</a>
                </div>
            </div>
        @endauth
    </div>
@endsection

@guest
@section('scripts')
    <script>
        (function () {
            const GUEST_SIMS_KEY = 'railbrazil_guest_simulacoes';

            function lerSimulacoes() {
                try {
                    const bruto = localStorage.getItem(GUEST_SIMS_KEY);
                    const parsed = bruto ? JSON.parse(bruto) : [];
                    return Array.isArray(parsed) ? parsed : [];
                } catch (e) {
                    return [];
                }
            }

            function salvarSimulacoes(lista) {
                try {
                    localStorage.setItem(GUEST_SIMS_KEY, JSON.stringify(lista));
                } catch (e) {
                    console.error('Erro ao salvar simulações no navegador:', e);
                }
            }

            function formatarBRL(valor) {
                return Number(valor || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
            }

            function formatarKm(valor) {
                return Number(valor || 0).toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' km';
            }

            function formatarDataHora(iso) {
                const d = iso ? new Date(iso) : new Date();
                if (isNaN(d.getTime())) return { data: '--/--/----', hora: '--:--' };
                return {
                    data: d.toLocaleDateString('pt-BR', { timeZone: 'America/Sao_Paulo' }),
                    hora: d.toLocaleTimeString('pt-BR', { timeZone: 'America/Sao_Paulo', hour: '2-digit', minute: '2-digit' })
                };
            }

            function criarSvgSeta() {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('class', 'w-3 h-3 text-slate-400 shrink-0');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('viewBox', '0 0 24 24');
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                path.setAttribute('stroke-width', '2');
                path.setAttribute('d', 'M14 5l7 7m0 0l-7 7m7-7H3');
                svg.appendChild(path);
                return svg;
            }

            function criarSvgLixeira() {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('class', 'w-5 h-5');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('viewBox', '0 0 24 24');
                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                path.setAttribute('stroke-width', '2');
                path.setAttribute('d', 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16');
                svg.appendChild(path);
                return svg;
            }

            function renderizarDashboardVisitante() {
                const lista = lerSimulacoes();
                const resumo = document.getElementById('guest-resumo');
                const btnPrint = document.getElementById('guest-btn-print');
                const tabelaWrapper = document.getElementById('guest-tabela-wrapper');
                const emptyState = document.getElementById('guest-empty-state');
                const tbody = document.getElementById('guest-tabela-body');

                tbody.innerHTML = '';

                if (lista.length === 0) {
                    resumo.classList.add('hidden');
                    btnPrint.classList.add('hidden');
                    tabelaWrapper.classList.add('hidden');
                    emptyState.classList.remove('hidden');
                    return;
                }

                resumo.classList.remove('hidden');
                btnPrint.classList.remove('hidden');
                tabelaWrapper.classList.remove('hidden');
                emptyState.classList.add('hidden');

                let totalFrete = 0;
                let totalKm = 0;
                let totalCo2 = 0;

                lista.forEach((sim) => {
                    const frete = Number(sim.custo_frete) || 0;
                    const km = Number(sim.distancia_km) || 0;
                    const co2 = Number(sim.economia_co2) || 0;
                    const toneladas = Number(sim.toneladas) || 0;

                    totalFrete += frete;
                    totalKm += km;
                    totalCo2 += co2;

                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-slate-50 transition-colors';

                    const tdData = document.createElement('td');
                    tdData.className = 'py-4 px-6 text-slate-500 font-medium whitespace-nowrap';
                    const dh = formatarDataHora(sim.created_at);
                    tdData.appendChild(document.createTextNode(dh.data));
                    const spanHora = document.createElement('span');
                    spanHora.className = 'block text-xs text-slate-400';
                    spanHora.textContent = dh.hora;
                    tdData.appendChild(spanHora);

                    const tdRota = document.createElement('td');
                    tdRota.className = 'py-4 px-6';
                    const divRota = document.createElement('div');
                    divRota.className = 'flex items-center gap-2';
                    const spanOrigem = document.createElement('span');
                    spanOrigem.className = 'font-bold text-slate-800';
                    spanOrigem.textContent = sim.origem || '';
                    const spanDestino = document.createElement('span');
                    spanDestino.className = 'font-bold text-slate-800';
                    spanDestino.textContent = sim.destino || '';
                    divRota.appendChild(spanOrigem);
                    divRota.appendChild(criarSvgSeta());
                    divRota.appendChild(spanDestino);
                    tdRota.appendChild(divRota);

                    const tdCarga = document.createElement('td');
                    tdCarga.className = 'py-4 px-6';
                    const spanMerc = document.createElement('span');
                    spanMerc.className = 'block font-semibold text-slate-700';
                    spanMerc.textContent = sim.mercadoria || '';
                    const spanTon = document.createElement('span');
                    spanTon.className = 'text-xs text-slate-500';
                    spanTon.textContent = toneladas.toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + ' Toneladas';
                    tdCarga.appendChild(spanMerc);
                    tdCarga.appendChild(spanTon);

                    const tdKm = document.createElement('td');
                    tdKm.className = 'py-4 px-6 text-slate-600 font-medium whitespace-nowrap';
                    tdKm.textContent = formatarKm(km);

                    const tdValor = document.createElement('td');
                    tdValor.className = 'py-4 px-6 text-right whitespace-nowrap';
                    const spanFrete = document.createElement('span');
                    spanFrete.className = 'block font-black text-amber-600';
                    spanFrete.textContent = formatarBRL(frete);
                    tdValor.appendChild(spanFrete);
                    if (co2 > 0) {
                        const spanCo2 = document.createElement('span');
                        spanCo2.className = 'text-[10px] font-bold text-emerald-500 uppercase tracking-widest mt-0.5 block';
                        spanCo2.textContent = '↓ ' + co2.toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + ' kg CO₂';
                        tdValor.appendChild(spanCo2);
                    }

                    const tdAcao = document.createElement('td');
                    tdAcao.className = 'py-4 px-6 text-right no-print';
                    const btnExcluir = document.createElement('button');
                    btnExcluir.type = 'button';
                    btnExcluir.className = 'text-slate-400 hover:text-red-500 transition-colors p-2 rounded-md hover:bg-red-50';
                    btnExcluir.title = 'Excluir Simulação';
                    btnExcluir.appendChild(criarSvgLixeira());
                    btnExcluir.addEventListener('click', function () {
                        if (!confirm('Tem certeza que deseja excluir esta simulação?')) return;
                        const atualizada = lerSimulacoes().filter((item) => item.id !== sim.id);
                        salvarSimulacoes(atualizada);
                        renderizarDashboardVisitante();
                    });
                    tdAcao.appendChild(btnExcluir);

                    tr.appendChild(tdData);
                    tr.appendChild(tdRota);
                    tr.appendChild(tdCarga);
                    tr.appendChild(tdKm);
                    tr.appendChild(tdValor);
                    tr.appendChild(tdAcao);
                    tbody.appendChild(tr);
                });

                document.getElementById('guest-total-count').textContent = String(lista.length);
                document.getElementById('guest-total-frete').textContent = formatarBRL(totalFrete);
                document.getElementById('guest-total-km').textContent = formatarKm(totalKm);
                document.getElementById('guest-total-co2').textContent = totalCo2.toLocaleString('pt-BR', { maximumFractionDigits: 0 }) + ' kg';

                document.getElementById('guest-footer-count').textContent = `Total (${lista.length} ${lista.length === 1 ? 'simulação' : 'simulações'})`;
                document.getElementById('guest-footer-km').textContent = formatarKm(totalKm);
                document.getElementById('guest-footer-frete').textContent = formatarBRL(totalFrete);
            }

            document.addEventListener('DOMContentLoaded', renderizarDashboardVisitante);
        })();
    </script>
@endsection
@endguest