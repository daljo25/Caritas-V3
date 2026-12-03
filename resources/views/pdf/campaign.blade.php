@php
    $logoPath = 'storage/'.setting('parish.vertical_logo');
    if (setting('parish.vertical_logo') && file_exists(public_path($logoPath))) {
        $logo = public_path($logoPath);
    } else {
        $logo = public_path('images/logo-v.svg');
    }

    $entidadPalabras = preg_split('/\s+/', trim((string) setting('parish.caritas_name')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $entidadLineas = [];

    foreach (array_chunk($entidadPalabras, 6) as $indice => $linea) {
        if ($indice > 1) {
            $entidadLineas[1] .= '…';

            break;
        }

        $entidadLineas[] = implode(' ', $linea);
    }
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />

    <style>
        @page {
            margin: 22px 24px;
        }

        body {
            margin: 0;
            font-family: helvetica, sans-serif;
            font-size: 9px;
            color: #111;
        }

        .membrete {
            text-align: left;
            font-size: 9px;
            line-height: 1.4;
        }

        .membrete .entidad {
            font-size: 11px;
            font-weight: bold;
        }

        .logo {
            width: 90px;
            height: auto;
        }

        .titulo {
            margin-top: 14px;
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .subtitulo {
            margin-top: 4px;
            text-align: center;
            font-size: 9px;
            color: #444;
        }

        table {
            width: 100%;
            margin-top: 14px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead {
            display: table-header-group;
        }

        th {
            border: 1px solid #333;
            background: #eee;
            padding: 4px 3px;
            text-align: left;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        td {
            border: 1px solid #999;
            padding: 3px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        tr {
            page-break-inside: avoid;
        }

        .aviso {
            margin-top: 10px;
            padding: 6px;
            border: 1px solid #c00;
            background: #fee;
            font-size: 8px;
            color: #900;
        }

        .pie {
            margin-top: 10px;
            font-size: 8px;
            color: #555;
        }
    </style>
</head>

<body>
    <table style="border: none; margin: 0;">
        <tr>
            <td style="border: none; width: 110px; padding: 0;">
                <img src="{{ $logo }}" class="logo" alt="Logo">
            </td>
            <td style="border: none; padding: 0;">
                <div class="membrete">
                    @foreach ($entidadLineas as $linea)
                        <div class="{{ $loop->first ? 'entidad' : '' }}">{{ $linea }}</div>
                    @endforeach
                    <div>{{ setting('parish.address') }}</div>
                    <div>{{ setting('parish.phone') }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="titulo">{{ $name !== '' ? $name : $campaign->name }}</div>
    <div class="subtitulo">
        Listado generado el {{ $generatedAt->format('d-m-Y H:i') }} · {{ $total }} registros encontrados
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($fields as $field)
                    <th>{{ $field->label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($fields as $field)
                        <td>{{ $field->display($row) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($fields) }}">No hay resultados con las condiciones seleccionadas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($truncated)
        <div class="aviso">
            El listado tiene {{ $total }} registros y el PDF incluye los primeros {{ $rows->count() }}.
            Usa la exportación a Excel para obtener el listado completo.
        </div>
    @endif

    <div class="pie">
        Campaña: {{ $campaign->name }} · Base: {{ $campaign->campaignSource()->label() }}
    </div>
</body>

</html>
