<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $personal['full_name'] ?? 'Curriculum Vitae' }}</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'DejaVu Sans', serif;
    font-size: 10pt;
    color: #1c1c1c;
    background: #ffffff;
    line-height: 1.5;
  }

  /* Gold accent stripe */
  .stripe { height: 8px; background: linear-gradient(90deg, #b8962e 0%, #d4af37 50%, #b8962e 100%); }

  /* Header */
  .header { padding: 30px 48px 20px; border-bottom: 1px solid #e8e0d0; background: #faf8f3; }
  .name { font-size: 26pt; font-weight: bold; color: #1a1208; letter-spacing: 1px; }
  .role-line {
    font-size: 11pt; color: #b8962e; margin: 4px 0 14px;
    font-style: italic; letter-spacing: 0.5px;
  }
  .contact-row { display: flex; flex-wrap: wrap; gap: 4px 20px; font-size: 8.5pt; color: #555; }

  /* Layout */
  .page { padding: 24px 48px 32px; }
  .two-col { display: flex; gap: 32px; }
  .col-main { flex: 2; }
  .col-side { flex: 1; }

  /* Sections */
  .section { margin-bottom: 20px; }
  .section-title {
    font-size: 9pt; font-weight: bold; text-transform: uppercase;
    letter-spacing: 2.5px; color: #b8962e;
    border-bottom: 1px solid #d4af37; padding-bottom: 3px; margin-bottom: 8px;
  }

  .summary-text { font-size: 9.5pt; color: #333; font-style: italic; }

  .skill-box {
    display: inline-block; border: 1px solid #d4af37;
    color: #1a1208; font-size: 7.5pt; padding: 2px 7px;
    border-radius: 2px; margin: 2px;
  }

  .exp-entry { margin-bottom: 14px; }
  .exp-top { display: flex; justify-content: space-between; }
  .exp-title { font-weight: bold; font-size: 10pt; color: #1a1208; }
  .exp-company { font-size: 9pt; color: #666; }
  .exp-date { font-size: 8pt; color: #999; }
  .bullet { font-size: 9pt; color: #333; padding-left: 12px; position: relative; margin-top: 3px; }
  .bullet::before { content: '◆'; color: #d4af37; position: absolute; left: 0; font-size: 6pt; top: 3px; }

  .edu-degree { font-weight: bold; font-size: 9.5pt; color: #1a1208; }
  .edu-school { font-size: 9pt; color: #666; }
  .edu-meta { font-size: 8pt; color: #999; }
  .section-entry { margin-bottom: 10px; }

  .proj-name { font-weight: bold; font-size: 9.5pt; color: #1a1208; }
  .proj-tech { font-size: 8pt; color: #b8962e; margin-top: 2px; }

  .footer { text-align: center; font-size: 7pt; color: #bbb; padding: 10px 48px; }
</style>
</head>
<body>

<div class="stripe"></div>

<div class="header">
  <div class="name">{{ $personal['full_name'] ?? 'Your Name' }}</div>
  <div class="role-line">{{ $targetRole }}</div>
  <div class="contact-row">
    @if(!empty($personal['email'])) <span>{{ $personal['email'] }}</span> @endif
    @if(!empty($personal['phone'])) <span>{{ $personal['phone'] }}</span> @endif
    @if(!empty($personal['location'])) <span>{{ $personal['location'] }}</span> @endif
    @if(!empty($personal['linkedin'])) <span>{{ $personal['linkedin'] }}</span> @endif
    @if(!empty($personal['github'])) <span>{{ $personal['github'] }}</span> @endif
  </div>
</div>

<div class="page">
  <div class="two-col">

    <!-- Main column -->
    <div class="col-main">
      @if(!empty($summary))
      <div class="section">
        <div class="section-title">Profile</div>
        <p class="summary-text">{{ $summary }}</p>
      </div>
      @endif

      @if(!empty($experience))
      <div class="section">
        <div class="section-title">Experience</div>
        @foreach($experience as $exp)
        <div class="exp-entry">
          <div class="exp-top">
            <div>
              <div class="exp-title">{{ $exp['job_title'] ?? '' }}</div>
              <div class="exp-company">{{ $exp['company'] ?? '' }}</div>
            </div>
            <div class="exp-date">{{ $exp['start_date'] ?? '' }}{{ !empty($exp['end_date']) ? ' – '.$exp['end_date'] : '' }}</div>
          </div>
          @foreach($exp['bullets'] ?? [] as $b)
            <div class="bullet">{{ $b }}</div>
          @endforeach
        </div>
        @endforeach
      </div>
      @endif

      @if(!empty($projects))
      <div class="section">
        <div class="section-title">Projects</div>
        @foreach($projects as $p)
        <div class="section-entry">
          <div class="proj-name">{{ $p['name'] ?? '' }}</div>
          @if(!empty($p['description'])) <div style="font-size:9pt;color:#555;">{{ $p['description'] }}</div> @endif
          @if(!empty($p['technologies'])) <div class="proj-tech">{{ implode(' · ', $p['technologies']) }}</div> @endif
        </div>
        @endforeach
      </div>
      @endif
    </div>

    <!-- Side column -->
    <div class="col-side">
      @if(!empty($skills))
      <div class="section">
        <div class="section-title">Skills</div>
        @foreach($skills as $skill)
          <span class="skill-box">{{ $skill }}</span>
        @endforeach
      </div>
      @endif

      @if(!empty($education))
      <div class="section">
        <div class="section-title">Education</div>
        @foreach($education as $edu)
        <div class="section-entry">
          <div class="edu-degree">{{ $edu['degree'] ?? '' }}</div>
          <div class="edu-school">{{ $edu['institution'] ?? '' }}</div>
          <div class="edu-meta">{{ $edu['field_of_study'] ?? '' }} {{ !empty($edu['end_date']) ? '· '.$edu['end_date'] : '' }}</div>
        </div>
        @endforeach
      </div>
      @endif

      @if(!empty($certifications))
      <div class="section">
        <div class="section-title">Certifications</div>
        @foreach($certifications as $cert)
          <div style="font-size:9pt;margin-bottom:4px;">{{ $cert['name'] ?? '' }}</div>
        @endforeach
      </div>
      @endif

      @if(!empty($languages))
      <div class="section">
        <div class="section-title">Languages</div>
        @foreach($languages as $lang)
          <div style="font-size:9pt;">{{ $lang }}</div>
        @endforeach
      </div>
      @endif
    </div>

  </div><!-- /two-col -->
</div>

<div class="footer">Alumni Compass Platform · Executive CV · ATS-Optimized</div>
</body>
</html>
