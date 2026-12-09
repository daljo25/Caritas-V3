@php
    /**
     * Vista del "Plan de trabajo" de Cáritas Diocesana de Sevilla.
     *
     * Variables esperadas (todas opcionales para poder previsualizar la
     * plantilla en blanco):
     *  - $name, $dni, $adults, $minors, $incomeAdults
     *  - $totalIncome, $totalExpenses, $balance (ya formateados, p. ej. "1.234,56")
     *  - $benefits, $coordination, $followUp, $observations
     *  - $regular, $irregular, $socialServices
     *  - $actionDocumentation, $actionFinancialManagement, $actionPublicServices, $actionTraining
     *  - $actionCoordination, $actionBasicNeeds, $actionDocumentationAid, $actionEmploymentSupport
     */
    $logo = public_path('images/plan-trabajo-logo.png');
    $square = public_path('images/square.webp');
    $squareX = public_path('images/square-x.webp');
    $fontRegular = public_path('fonts/GilliusADF-Regular.ttf');
    $fontBold = public_path('fonts/GilliusADF-Bold.ttf');
    $fontItalic = public_path('fonts/GilliusADF-Italic.ttf');
    $fontBoldItalic = public_path('fonts/GilliusADF-BoldItalic.ttf');

    $regular = $regular ?? false;
    $irregular = $irregular ?? false;
    $socialServices = $socialServices ?? false;
    $actionDocumentation = $actionDocumentation ?? false;
    $actionFinancialManagement = $actionFinancialManagement ?? false;
    $actionPublicServices = $actionPublicServices ?? false;
    $actionTraining = $actionTraining ?? false;
    $actionCoordination = $actionCoordination ?? false;
    $actionBasicNeeds = $actionBasicNeeds ?? false;
    $actionDocumentationAid = $actionDocumentationAid ?? false;
    $actionEmploymentSupport = $actionEmploymentSupport ?? false;

    $followUp = $followUp ?? '';
    $observations = $observations ?? '';
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8" />

    <style>
        @font-face {
            font-family: 'Gillius';
            src: url('{{ $fontRegular }}');
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: 'Gillius';
            src: url('{{ $fontBold }}');
            font-weight: bold;
            font-style: normal;
        }

        @font-face {
            font-family: 'Gillius';
            src: url('{{ $fontItalic }}');
            font-weight: normal;
            font-style: italic;
        }

        @font-face {
            font-family: 'Gillius';
            src: url('{{ $fontBoldItalic }}');
            font-weight: bold;
            font-style: italic;
        }

        @page {
            margin: 0;
            size: A4;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Gillius', sans-serif;
            font-size: 12pt;
            color: #000;
        }

        .page {
            position: relative;
            width: 595.28pt;
            height: 841.89pt;
        }

        .page+.page {
            page-break-before: always;
        }

        .abs {
            position: absolute;
            line-height: 0.8567em;
            white-space: nowrap;
        }

        .title {
            font-size: 15pt;
        }

        .section {
            font-size: 14.04pt;
            text-decoration: underline;
        }

        .small {
            font-size: 11.04pt;
        }

        .value {
            position: absolute;
            line-height: 0.8567em;
            white-space: nowrap;
            overflow: hidden;
        }

        .value-wrap {
            position: absolute;
            line-height: 0.8567em;
            white-space: normal;
        }

        .checkbox-img {
            position: absolute;
            width: 15px;
            height: 15px;
        }

        .page2-border {
            position: absolute;
            left: 41.88pt;
            top: 36.48pt;
            width: 511.08pt;
            height: 768.96pt;
            border: 0.75pt solid #000;
        }
    </style>
</head>

<body>
    <div class="page">
        <img src="{{ $logo }}" alt="Cáritas Diocesana de Sevilla"
            style="position: absolute; left: 21.72pt; top: 20.28pt; width: 69pt; height: 49.44pt;" />

        <div class="abs title" style="left: 0; width: 595.28pt; text-align: center; top: 71.69pt;">PLAN DE TRABAJO</div>

        <div class="abs section" style="left: 40.68pt; top: 93.50pt;">A. Datos de identificación</div>

        <div class="abs" style="left: 41.40pt; top: 118.26pt;">Nombre y apellidos:</div>
        <div class="abs" style="left: 423.94pt; top: 118.26pt;">DNI/ NIE /Pasaporte:</div>
        <div class="value" style="left: 42.60pt; top: 135.84pt; width: 360.60pt; line-height: 0.8567em;">{{ $name ?? '' }}</div>
        <div class="value" style="left: 425.16pt; top: 135.84pt; width: 127.20pt; line-height: 0.8567em;">{{ $dni ?? '' }}</div>

        <div class="abs section" style="left: 40.68pt; top: 162.26pt;">B. Datos de realidad familiar</div>

        <div class="abs" style="left: 41.40pt; top: 188.58pt;">Nº personas adultas:</div>
        <div class="value" style="left: 155.76pt; top: 186.24pt; width: 26.52pt; line-height: 0.8567em;">{{ $adults ?? '' }}</div>
        <div class="abs small" style="left: 336.67pt; top: 189.13pt;">(Situación administrativa personas migrantes)</div>

        <div class="abs" style="left: 41.40pt; top: 210.30pt;">Nº menores:</div>
        <div class="value" style="left: 120.36pt; top: 207.96pt; width: 26.52pt; line-height: 0.8567em;">{{ $minors ?? '' }}</div>
        <div class="abs" style="left: 385.03pt; top: 210.30pt;">Regular :</div>
        <img src="{{ $regular ? $squareX : $square }}" class="checkbox-img" style="left: 437.89pt; top: 212.73pt;" alt="">

        <div class="abs" style="left: 41.40pt; top: 232.02pt;">Nº personas adultas que generan ingresos:</div>
        <div class="value" style="left: 262.08pt; top: 229.68pt; width: 26.52pt; line-height: 0.8567em;">{{ $incomeAdults ?? '' }}</div>
        <div class="abs" style="left: 382.87pt; top: 232.02pt;">Irregular:</div>
        <img src="{{ $irregular ? $squareX : $square }}" class="checkbox-img" style="left: 437.89pt; top: 234.98pt;" alt="">

        <div class="abs section" style="left: 41.40pt; top: 256.13pt;">C. Datos de realidad socioeconómica</div>

        <div class="abs" style="left: 40pt; top: 281.25pt; width: 126.54pt; text-align: right;">Cantidad total ingresos:</div>
        <div class="value" style="left: 178.44pt; top: 279.96pt; width: 70.68pt; line-height: 0.8567em;">{{ $totalIncome ?? '' }}</div>
        <div class="abs" style="left: 260.93pt; top: 281.25pt;">€</div>

        <div class="abs" style="left: 40pt; top: 300.57pt; width: 126.54pt; text-align: right;">Cantidad total gastos:</div>
        <div class="value" style="left: 178.44pt; top: 299.28pt; width: 70.68pt; line-height: 0.8567em;">{{ $totalExpenses ?? '' }}</div>
        <div class="abs" style="left: 260.93pt; top: 300.57pt;">€</div>

        <div class="abs" style="left: 40pt; top: 319.89pt; width: 126.54pt; text-align: right;">Balance final:</div>
        <div class="value" style="left: 179.09pt; top: 318.60pt; width: 70.68pt; line-height: 0.8567em;">{{ $balance ?? '' }}</div>
        <div class="abs" style="left: 260.93pt; top: 319.89pt;">€</div>

        <div class="abs section" style="left: 41.40pt; top: 342.77pt;">D. Datos de redes y recursos</div>

        <div class="abs" style="left: 41.40pt; top: 367.89pt;">Acude a Servicios Sociales</div>
        <img src="{{ $socialServices ? $squareX : $square }}" class="checkbox-img" style="left: 183.60pt; top: 370.47pt;" alt="">

        <div class="abs" style="left: 41.40pt; top: 386.73pt; width: 130pt; white-space: normal; line-height: 0.8567em;">Prestaciones activadas (I.M.V., R.A.I., Desempleo, Ay. Familiar):</div>
        <div class="value-wrap" style="left: 185.04pt; top: 398.15pt; width: 367.20pt; height: 28.80pt;">{{ $benefits ?? '' }}</div>

        <div class="abs section" style="left: 41.40pt; top: 437.71pt;">E. Datos Plan de Trabajo</div>

        <div class="abs" style="left: 41.40pt; top: 462.35pt;">1.Acciones de promoción que se compromete a realizar la familia participante.</div>

        <img src="{{ $actionDocumentation ? $squareX : $square }}" class="checkbox-img" style="left: 54.98pt; top: 489.93pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 480.71pt; width: 476.38pt; white-space: normal; line-height: 0.8567em;">DOCUMENTACIÓN: gestionar documentación administrativa pertinente para el acceso a recursos y prestaciones (empadronamiento, documentación, gestiones…).</div>

        <img src="{{ $actionFinancialManagement ? $squareX : $square }}" class="checkbox-img" style="left: 54.98pt; top: 522.65pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 513.35pt; width: 476.38pt; white-space: normal; line-height: 0.8567em;">GESTIÓN ECONÓMICA FAMILIAR: Acompañamiento en la gestión adecuada de ingresos y gastos, de la economía doméstica, estableciendo prioridades.</div>

        <img src="{{ $actionPublicServices ? $squareX : $square }}" class="checkbox-img" style="left: 54.65pt; top: 555.71pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 545.99pt; width: 476.38pt; white-space: normal; line-height: 0.8567em;">ACCESO A OTROS SERVICIOS PÚBLICOS: Solicitar y/o acudir a citas de servicios sociales comunitarios del Ayuntamiento y a servicios de salud, empleo, vivienda, discapacidad…</div>

        <img src="{{ $actionTraining ? $squareX : $square }}" class="checkbox-img" style="left: 54.65pt; top: 587.45pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 578.63pt; width: 476.38pt; white-space: normal; line-height: 0.8567em;">FORMACIÓN Y EMPLEO: Búsqueda y realización de formación, educación para adultos, y/o búsqueda activa de empleo para miembros en situación de desempleo.</div>

        <div class="abs" style="left: 41.40pt; top: 611.18pt;">2.Acciones de promoción que se compromete a realizar la familia participante.</div>

        <img src="{{ $actionCoordination ? $squareX : $square }}" class="checkbox-img" style="left: 54.65pt; top: 631.96pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 630.02pt;">COORDINACIÓN/ DERIVACIÓN A OTROS RECURSOS. Determinar:</div>
        <div class="value" style="left: 439.20pt; top: 628.80pt; width: 111.72pt; line-height: 0.8567em;">{{ $coordination ?? '' }}</div>

        <img src="{{ $actionBasicNeeds ? $squareX : $square }}" class="checkbox-img" style="left: 54.65pt; top: 651.60pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 649.34pt; width: 476.38pt; white-space: normal; line-height: 0.8567em;">ATENCIÓN A LAS NECESIDADES BÁSICAS: desde la Cáritas parroquial (alimentación, ropa…).</div>

        <img src="{{ $actionDocumentationAid ? $squareX : $square }}" class="checkbox-img" style="left: 54.65pt; top: 676.78pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 668.18pt; width: 476.38pt; white-space: normal; line-height: 0.8567em;">DOCUMENTACIÓN: gestionar documentación administrativa pertinente para el acceso a recursos y prestaciones (empadronamiento, documentación, IMV, gestiones...).</div>

        <img src="{{ $actionEmploymentSupport ? $squareX : $square }}" class="checkbox-img" style="left: 53.98pt; top: 702.96pt;" alt="">
        <div class="abs" style="left: 76.58pt; top: 701.30pt; width: 476.38pt; white-space: normal; line-height: 0.8567em;">FORMACIÓN/ACCESO AL EMPLEO: búsqueda y/o apoyo en la formación o en el empleo.</div>

        <div class="abs" style="left: 41.40pt; top: 720.14pt;">3. Acciones de promoción acordadas que serán revisadas para dar continuidad al apoyo.</div>
        <div class="value-wrap" style="left: 42.19pt; top: 742.92pt; width: 509.40pt; height: 28.80pt;">{!! nl2br(e($followUp)) !!}</div>

        <div class="abs" style="left: 41.40pt; top: 774.04pt;">4. Se pueden añadir más observaciones en la parte posterior del documento.</div>
    </div>

    @php
        $observationText = str_replace(["\r\n", "\r"], "\n", $observations);
        $observationLines = $observationText === ''
            ? []
            : explode("\n", wordwrap($observationText, 92, "\n", true));
        $observationPages = array_chunk($observationLines, 48);

        if ($observationPages === []) {
            $observationPages = [[]];
        }
    @endphp

    @foreach ($observationPages as $pageLines)
        <div class="page">
            <div class="page2-border"></div>
            <div class="value-wrap" style="left: 44.39pt; top: 38pt; width: 507pt; height: 765pt;">{!! nl2br(e(implode("\n", $pageLines))) !!}</div>
        </div>
    @endforeach
</body>

</html>
