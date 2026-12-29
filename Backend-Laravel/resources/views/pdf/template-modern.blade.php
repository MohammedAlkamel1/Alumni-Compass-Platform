<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $personal['full_name'] ?? 'Curriculum Vitae' }} – CV</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'DejaVu Sans', Arial, sans-serif;
    font-size: 10pt;
    color: #1a1a2e;
    background: #ffffff;
    line-height: 1.5;
  }

  /* ── Header ────────────────────────────────────────── */
  .header {
    background: linear-gradient(135deg, #0f3460 0%, #16213e 50%, #0f3460 100%);
    color: #ffffff;
    padding: 32px 40px 24px;
    position: relative;
    overflow: hidden;
  }
  .header::after {
    content: '';
    position: absolute;
    bottom: 0; right: 0;
    width: 160px; height: 100%;
    background: rgba(255,255,255,0.04);
    transform: skewX(-15deg);
  }
  .header-name {
    font-size: 26pt;
    font-weight: bold;
    letter-spacing: 1px;
    margin-bottom: 4px;
    color: #e2e8f0;
  }
  .header-role {
    font-size: 12pt;
    color: #7ec8e3;
    margin-bottom: 16px;
    font-weight: normal;
  }
  .header-contact {
    display: flex;
    flex-wrap: wrap;
    gap: 6px 20px;
    font-size: 8.5pt;
    color: #cbd5e1;
  }
  .contact-item { display: inline-block; }
  .contact-item .icon { margin-right: 4px; }

  /* ── Layout ─────────────────────────────────────────── */
  .body {
    display: flex;
    padding: 0;
  }
  .sidebar {
    width: 34%;
    background: #f0f4f8;
    padding: 28px 20px;
    border-right: 2px solid #e2e8f0;
  }
  .main-content {
    width: 66%;
    padding: 28px 32px;
  }

  /* ── Section ────────────────────────────────────────── */
  .section { margin-bottom: 22px; }
  .section-title {
    font-size: 9pt;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #0f3460;
    border-bottom: 2px solid #7ec8e3;
    padding-bottom: 4px;
    margin-bottom: 10px;
  }
  .sidebar .section-title { color: #16213e; border-color: #0f3460; }

  /* ── Skills ─────────────────────────────────────────── */
  .skill-tag {
    display: inline-block;
    background: #0f3460;
    color: #e2e8f0;
    font-size: 7.5pt;
    padding: 2px 8px;
    border-radius: 10px;
    margin: 2px 2px 2px 0;
  }

  /* ── Experience ─────────────────────────────────────── */
  .exp-entry { margin-bottom: 14px; }
  .exp-header { display: flex; justify-content: space-between; align-items: flex-start; }
  .exp-title { font-size: 10.5pt; font-weight: bold; color: #0f3460; }
  .exp-company { font-size: 9.5pt; color: #4a5568; }
  .exp-dates { font-size: 8pt; color: #718096; white-space: nowrap; }
  .exp-bullet {
    font-size: 9pt;
    color: #2d3748;
    padding-left: 12px;
    margin-top: 3px;
    position: relative;
  }
  .exp-bullet::before {
    content: '▸';
    color: #7ec8e3;
    position: absolute;
    left: 0;
    font-size: 8pt;
    top: 1px;
  }

  /* ── Education ──────────────────────────────────────── */
  .edu-entry { margin-bottom: 10px; }
  .edu-degree { font-size: 10pt; font-weight: bold; color: #0f3460; }
  .edu-institution { font-size: 9pt; color: #4a5568; }
  .edu-meta { font-size: 8pt; color: #718096; }

  /* ── Projects ───────────────────────────────────────── */
  .proj-entry { margin-bottom: 12px; }
  .proj-name { font-size: 10pt; font-weight: bold; color: #0f3460; }
  .proj-desc { font-size: 9pt; color: #4a5568; margin-top: 2px; }
  .proj-tech { font-size: 8pt; color: #718096; margin-top: 3px; }
  .proj-tech span {
    display: inline-block;
    background: #e2e8f0;
    padding: 1px 6px;
    border-radius: 4px;
    margin-right: 3px;
  }

  /* ── Summary ────────────────────────────────────────── */
  .summary-text { font-size: 9.5pt; color: #2d3748; line-height: 1.6; }

  /* ── Languages / Certs ──────────────────────────────── */
  .lang-item, .cert-item {
    font-size: 9pt;
    color: #2d3748;
    padding: 2px 0;
  }

  /* ── Footer ─────────────────────────────────────────── */
  .footer {
    text-align: center;
    font-size: 7.5pt;
    color: #a0aec0;
    padding: 10px 40px 16px;
    border-top: 1px solid #e2e8f0;
  }
  .ats-badge {
    display: inline-block;
    background: #e6fffa;
    color: #234e52;
    font-size: 7pt;
    padding: 1px 8px;
    border-radius: 8px;
    border: 1px solid #b2f5ea;
    margin-left: 6px;
  }
</style>
</head>
<body>

<!-- ══ HEADER ══════════════════════════════════════════════════════════ -->
<div class="header">
  <div class="header-name">{{ $personal['full_name'] ?? 'Your Name' }}</div>
  <div class="header-role">{{ $targetRole }}</div>
  <div class="header-contact">
    @if(!empty($personal['email']))
      <span class="contact-item">✉ {{ $personal['email'] }}</span>
    @endif
    @if(!empty($personal['phone']))
      <span class="contact-item">✆ {{ $personal['phone'] }}</span>
    @endif
    @if(!empty($personal['location']))
      <span class="contact-item">📍 {{ $personal['location'] }}</span>
    @endif
    @if(!empty($personal['linkedin']))
      <span class="contact-item">in {{ $personal['linkedin'] }}</span>
    @endif
    @if(!empty($personal['github']))
      <span class="contact-item">⌥ {{ $personal['github'] }}</span>
    @endif
  </div>
</div>

<!-- ══ BODY ════════════════════════════════════════════════════════════ -->
<div class="body">

  <!-- ── SIDEBAR ─────────────────────────────────────── -->
  <div class="sidebar">

    @if(!empty($skills))
    <div class="section">
      <div class="section-title">Technical Skills</div>
      @foreach($skills as $skill)
        <span class="skill-tag">{{ $skill }}</span>
      @endforeach
    </div>
    @endif

    @if(!empty($education))
    <div class="section">
      <div class="section-title">Education</div>
      @foreach($education as $edu)
      <div class="edu-entry">
        <div class="edu-degree">{{ $edu['degree'] ?? '' }}</div>
        <div class="edu-institution">{{ $edu['institution'] ?? '' }}</div>
        <div class="edu-meta">
          {{ $edu['field_of_study'] ?? '' }}
          @if(!empty($edu['start_date']) || !empty($edu['end_date']))
            &bull; {{ $edu['start_date'] ?? '' }}{{ !empty($edu['end_date']) ? ' – ' . $edu['end_date'] : '' }}
          @endif
          @if(!empty($edu['gpa']))
            &bull; GPA: {{ $edu['gpa'] }}
          @endif
        </div>
      </div>
      @endforeach
    </div>
    @endif

    @if(!empty($certifications))
    <div class="section">
      <div class="section-title">Certifications</div>
      @foreach($certifications as $cert)
      <div class="cert-item">
        <strong>{{ $cert['name'] ?? '' }}</strong>
        @if(!empty($cert['issuer'])) <br><small>{{ $cert['issuer'] }}</small> @endif
        @if(!empty($cert['date'])) <br><small style="color:#718096;">{{ $cert['date'] }}</small> @endif
      </div>
      @endforeach
    </div>
    @endif

    @if(!empty($languages))
    <div class="section">
      <div class="section-title">Languages</div>
      @foreach($languages as $lang)
        <div class="lang-item">• {{ $lang }}</div>
      @endforeach
    </div>
    @endif

  </div><!-- /sidebar -->

  <!-- ── MAIN CONTENT ────────────────────────────────── -->
  <div class="main-content">

    @if(!empty($summary))
    <div class="section">
      <div class="section-title">Professional Summary</div>
      <p class="summary-text">{{ $summary }}</p>
    </div>
    @endif

    @if(!empty($experience))
    <div class="section">
      <div class="section-title">Professional Experience</div>
      @foreach($experience as $exp)
      <div class="exp-entry">
        <div class="exp-header">
          <div>
            <div class="exp-title">{{ $exp['job_title'] ?? 'Position' }}</div>
            <div class="exp-company">{{ $exp['company'] ?? '' }}
              @if(!empty($exp['location'])) – {{ $exp['location'] }} @endif
            </div>
          </div>
          <div class="exp-dates">
            {{ $exp['start_date'] ?? '' }}{{ !empty($exp['end_date']) ? ' – ' . $exp['end_date'] : '' }}
          </div>
        </div>
        @foreach($exp['bullets'] ?? [] as $bullet)
          <div class="exp-bullet">{{ $bullet }}</div>
        @endforeach
      </div>
      @endforeach
    </div>
    @endif

    @if(!empty($projects))
    <div class="section">
      <div class="section-title">Projects</div>
      @foreach($projects as $proj)
      <div class="proj-entry">
        <div class="proj-name">{{ $proj['name'] ?? 'Project' }}</div>
        @if(!empty($proj['description']))
          <div class="proj-desc">{{ $proj['description'] }}</div>
        @endif
        @if(!empty($proj['technologies']))
          <div class="proj-tech">
            @foreach($proj['technologies'] as $tech)
              <span>{{ $tech }}</span>
            @endforeach
          </div>
        @endif
      </div>
      @endforeach
    </div>
    @endif

  </div><!-- /main-content -->

</div><!-- /body -->

<!-- ══ FOOTER ══════════════════════════════════════════════════════════ -->
<div class="footer">
  Generated by Alumni Compass Platform &bull; AI-Optimized CV
  <span class="ats-badge">ATS-Friendly</span>
</div>

</body>
</html>
