<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Teste LWSA - Paulo Neto</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #0f1216;
            --card: #171b21;
            --border: #2a2f37;
            --text: #e7e9ec;
            --muted: #9aa4b2;
            --accent: #5b8cff;
            --ok: #35c17a;
            --warn: #e0a63a;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 2.5rem 1.5rem;
        }
        .wrap { max-width: 960px; margin: 0 auto; }
        h1 { font-size: 1.5rem; margin-bottom: 0.25rem; }
        .subtitle { color: var(--muted); margin-bottom: 2rem; font-size: 0.9rem; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2.5rem; }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1rem 1.25rem;
        }
        .card .label { color: var(--muted); font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em; }
        .card .value { font-size: 1.6rem; font-weight: 600; margin-top: 0.35rem; }
        table { width: 100%; border-collapse: collapse; background: var(--card); border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
        th, td { text-align: left; padding: 0.75rem 1rem; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        th { color: var(--muted); font-weight: 500; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em; }
        tr:last-child td { border-bottom: none; }
        .badge { display: inline-block; padding: 0.15rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
        .badge.ok { background: rgba(53,193,122,0.15); color: var(--ok); }
        .badge.warn { background: rgba(224,166,58,0.15); color: var(--warn); }
        a.download { color: var(--accent); text-decoration: none; font-weight: 500; }
        a.download:hover { text-decoration: underline; }
        .empty { color: var(--muted); }
        code { background: rgba(255,255,255,0.06); padding: 0.1rem 0.4rem; border-radius: 4px; font-size: 0.85em; }
        footer { margin-top: 2.5rem; color: var(--muted); font-size: 0.8rem; }
        footer p { margin: 0 0 0.5rem; }
        footer ol { margin: 0; padding-left: 1.25rem; }
        footer li { margin-bottom: 0.5rem; line-height: 1.5; }
        footer li:last-child { margin-bottom: 0; }
        footer strong { color: var(--text); }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Processador Incremental de Logs e Gerador de Relatórios (CSV)</h1>
    <p class="subtitle"> Criado em 10/07/2026 por <a href="https://www.linkedin.com/in/pauloneto-sousa/" target="_blank">Paulo Neto</a></p>

    <div class="cards">
        <div class="card">
            <div class="label">Registros no banco</div>
            <div class="value">{{ number_format($summary['total_logs']) }}</div>
        </div>
        <div class="card">
            <div class="label">Consumidores distintos</div>
            <div class="value">{{ number_format($summary['distinct_consumers']) }}</div>
        </div>
        <div class="card">
            <div class="label">Serviços distintos</div>
            <div class="value">{{ number_format($summary['distinct_services']) }}</div>
        </div>
        <div class="card">
            <div class="label">Última Atualização</div>
            <div class="value" style="font-size: 1.1rem;">{{ $summary['last_processed_at'] ?? '—' }}</div>
        </div>
    </div>

    <table>
        <thead>
        <tr>
            <th>Relatório</th>
            <th>Arquivo</th>
            <th>Status</th>
            <th>Gerado em</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @foreach ($reports as $report)
            <tr>
                <td>{{ $report['title'] }}</td>
                <td><code>{{ $report['filename'] }}</code></td>
                <td>
                    @if ($report['exists'])
                        <span class="badge ok">gerado</span>
                    @else
                        <span class="badge warn">pendente</span>
                    @endif
                </td>
                <td>{{ $report['generated_at'] ?? '—' }}</td>
                <td>
                    @if ($report['exists'])
                        <a class="download" href="{{ route('reports.download', $report['filename']) }}">Baixar</a>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <footer>
        <ol>
            <li>
                <code>docker compose exec app php artisan logs:process logs.txt/logs.txt</code> — lê o arquivo de log e
                <strong>grava as linhas novas no banco</strong> (ingestão incremental;
                roda de novo e só processa o que ainda não tinha sido lido).
            </li>
            <li>
                <code>docker compose exec app php artisan reports:generate</code> — lê o que
                <strong>já está no banco</strong> e gera os 3 CSVs agregados. Não olha o
                arquivo de log; se você adicionou linhas novas e não rodou
                <code>logs:process</code> de novo, elas não aparecem no relatório.
            </li>
        </ol>
    </footer>
</div>
</body>
</html>
