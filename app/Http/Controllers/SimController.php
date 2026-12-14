<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\TarifaRegulada;
use App\Models\Simulacao;
use App\Models\TarifaFixa;

class SimController extends Controller
{
    // TELAS
    public function index()
    {
        $url = "https://news.google.com/rss/search?q=ferrovia+logistica+brasil&hl=pt-BR&gl=BR&ceid=BR:pt-419";
        $xml = @simplexml_load_file($url);

        $noticias = [];
        $contador = 0;

        // Se o XML carregar, formata as 3 primeiras notícias
        if ($xml && isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                if ($contador >= 3)
                    break;

                $noticias[] = [
                    'title' => (string) $item->title,
                    // Limpa o HTML nativo do RSS e limita a 100 caracteres
                    'excerpt' => \Illuminate\Support\Str::limit(strip_tags((string) $item->description), 100),
                    'date' => strtoupper(\Carbon\Carbon::parse((string) $item->pubDate)->translatedFormat('d M Y')),
                    'tag' => 'Mercado',
                    'link' => (string) $item->link,
                    // Imagem genérica
                    'img' => 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?q=80&w=1170&auto=format'
                ];
                $contador++;
            }
        }

        return view('home', ['news' => $noticias]);
    }

    public function simulador()
    {
        return view('simulador');
    }

    public function sobre()
    {
        return view('sobre');
    }

    // --- MÉTODOS DE API ---

    public function calcularFrete(Request $request)
    {
        $distanciaTotal = $request->input('distanciaKm');
        $concessionaria = $request->input('concessionaria');
        $mercadoria = $request->input('mercadoria');
        $toneladas = $request->input('toneladas');

        if ($request->input('modo') === 'fixa') {
            $valor = null;

            // Visitantes podem simular tarifas fixas personalizadas localmente no navegador
            if (auth()->guest() && $request->filled('tarifaFixaOverride')) {
                $validado = $request->validate([
                    'tarifaFixaOverride' => ['numeric', 'min:0', 'max:99999999.99'],
                ]);
                $valor = (float) $validado['tarifaFixaOverride'];
            } else {
                $valor = TarifaFixa::valorPara((string) $mercadoria, auth()->id());
            }

            if ($valor === null) {
                return response()->json(['erro' => 'Tarifa Indisponível']);
            }

            $custoFreteTotal = $valor * $toneladas;

            return response()->json([
                'sucesso' => true,
                'custoFrete' => $custoFreteTotal,
                'economia' => $custoFreteTotal * 0.38,
                'litros' => (($distanciaTotal * $toneladas) / 1000) * 3.33,
            ]);
        }

        $faixas = TarifaRegulada::where('concessionaria', $concessionaria)
            ->whereRaw('LOWER(mercadoria) = ?', [strtolower($mercadoria)])
            ->where('tipo_tarifa', 'TETO_ANTT')
            ->orderBy('km_inicial', 'ASC')
            ->get();

        // SE NÃO ENCONTRAR FAIXAS PARA A MERCADORIA, USA A TARIFA TETO DE "DEMAIS PRODUTOS"
        if ($faixas->isEmpty()) {
            $faixas = TarifaRegulada::where('concessionaria', $concessionaria)
                ->whereRaw('LOWER(mercadoria) = ?', ['demais produtos'])
                ->where('tipo_tarifa', 'TETO_ANTT')
                ->orderBy('km_inicial', 'ASC')
                ->get();
        }

        // Se ainda assim for vazio, retorna indisponível
        if ($faixas->isEmpty()) {
            return response()->json(['erro' => 'Tarifa Indisponível']);
        }

        $custoVariavelTotal = 0;
        $parcelaFixa = $faixas->first()->parcela_fixa;

        if ($concessionaria === 'RMC') {
            $distanciaTotal = ceil($distanciaTotal / 20) * 20;
        }

        foreach ($faixas as $faixa) {
            $inicio = $faixa->km_inicial;
            $fim = $faixa->km_final;

            if ($distanciaTotal >= $inicio || $inicio == 0) {
                $limiteInferior = ($inicio == 0) ? 0 : $inicio - 1;
                $kmNestaFaixa = min($distanciaTotal, $fim) - $limiteInferior;
                $custoVariavelTotal += ($kmNestaFaixa * $faixa->parcela_variavel);
            }
        }

        $tarifaUnitaria = $parcelaFixa + $custoVariavelTotal;
        $custoFreteTotal = $tarifaUnitaria * $toneladas;

        $economia = $custoFreteTotal * 0.38;
        $consumoLitros = (($distanciaTotal * $toneladas) / 1000) * 3.33;

        return response()->json([
            'sucesso' => true,
            'custoFrete' => $custoFreteTotal,
            'economia' => $economia,
            'litros' => $consumoLitros
        ]);
    }
    // INTEGRAÇÕES COM SUPABASE 

    private $supaKey;
    private $supaUrl;

    public function __construct()
    {
        $this->supaKey = env('SUPABASE_KEY');
        $this->supaUrl = env('SUPABASE_URL');
    }

    public function getTerminais()
    {
        $response = Http::withHeaders([
            'apikey' => $this->supaKey,
            'Authorization' => 'Bearer ' . $this->supaKey
        ])->post($this->supaUrl . 'rpc/get_terminais_geojson');

        return response($response->body())->header('Content-Type', 'application/json');
    }

    public function getRota(Request $request)
{
    $lat1 = $request->input('lat1');
    $lng1 = $request->input('lng1');
    $lat2 = $request->input('lat2');
    $lng2 = $request->input('lng2');

    if (!is_numeric($lat1) || !is_numeric($lng1) || !is_numeric($lat2) || !is_numeric($lng2)) {
        return response()->json(["error" => "Coordenadas de origem e destino são obrigatórias."], 400);
    }

    $headers = [
        'apikey' => $this->supaKey,
        'Authorization' => 'Bearer ' . $this->supaKey
    ];

    $nodeStart = Http::withHeaders($headers)
        ->post($this->supaUrl . 'rpc/get_nearest_node', ['lat' => (float) $lat1, 'lng' => (float) $lng1])
        ->json();

    $nodeEnd = Http::withHeaders($headers)
        ->post($this->supaUrl . 'rpc/get_nearest_node', ['lat' => (float) $lat2, 'lng' => (float) $lng2])
        ->json();

    if (!is_numeric($nodeStart) || !is_numeric($nodeEnd)) {
        return response()->json(["error" => "Não foi possível encontrar um trilho próximo."], 400);
    }

    $rota = Http::withHeaders($headers)
        ->post($this->supaUrl . 'rpc/get_rail_route', [
            'source_id' => (int) $nodeStart,
            'target_id' => (int) $nodeEnd
        ])->json();

    return response()->json($rota);
}

    public function getMalha(Request $request)
    {
        try {
            $url = $this->supaUrl . "malha_ferroviaria?select=id,linha,concessionaria,bitola,sentido,uf,geom";

            $response = Http::withHeaders([
                'apikey' => $this->supaKey,
                'Authorization' => 'Bearer ' . $this->supaKey
            ])->get($url);

            if ($response->failed()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Erro ao comunicar com a API do Supabase.'
                ], 500);
            }

            $dados = $response->json();
            $featuresArray = [];

            if (is_array($dados)) {
                foreach ($dados as $item) {
                    if (isset($item['geom'])) {
                        $geom = is_string($item['geom']) ? json_decode($item['geom'], true) : $item['geom'];

                        if ($geom) {
                            $featuresArray[] = [
                                "type" => "Feature",
                                "properties" => [
                                    "id" => $item['id'] ?? null,
                                    "linha" => $item['linha'] ?? 'Sem Nome',
                                    "concessionaria" => trim($item['concessionaria'] ?? 'N/A'),
                                    "bitola" => $item['bitola'] ?? 'N/A',
                                    "sentido" => trim($item['sentido'] ?? 'N/A'),
                                    "uf" => $item['uf'] ?? ''
                                ],
                                "geometry" => $geom
                            ];
                        }
                    }
                }
            }

            return response()->json([
                "type" => "FeatureCollection",
                "features" => $featuresArray
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function salvarSimulacao(Request $request)
    {
        $dados = $request->validate([
            'origem'       => ['required', 'string', 'max:255'],
            'destino'      => ['required', 'string', 'max:255'],
            'mercadoria'   => ['required', 'string', 'max:255'],
            'toneladas'    => ['required', 'numeric', 'min:0'],
            'distancia_km' => ['required', 'numeric', 'min:0'],
            'custo_frete'  => ['required', 'numeric', 'min:0'],
            'economia_co2' => ['required', 'numeric', 'min:0'],
        ]);

        // O user_id vem sempre da sessão, nunca do navegador
        Simulacao::create($dados + ['user_id' => auth()->id()]);

        return response()->json(['status' => 'sucesso', 'mensagem' => 'Salvo no Dashboard!']);
    }

    public function excluirSimulacao($id)
    {
        // Procura a simulação pelo ID, mas garante que pertence ao utilizador logado
        $simulacao = Simulacao::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        // Se existir, apaga do banco de dados
        if ($simulacao) {
            $simulacao->delete();
        }

        return redirect()->route('dashboard')->with('sucesso', 'Simulação excluída com sucesso!');
    }

}