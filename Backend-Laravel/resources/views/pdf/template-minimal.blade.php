<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $personal['full_name'] ?? 'Curriculum Vitae' }}</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'DejaVu Sans', Arial, sans-serif;
    font-size: 10pt;
    color: #111111;
    background: #ffffff;
    padding: 40px 48px;
    line-height: 1.55;
  }

  /* Header */
  .name { font-size: 24pt; font-weight: bold; color: #111111; margin-bottom: 2px; }
  .role { font-size: 12pt; color: #555; margin-bottom: 10px; }
  .contact-bar {
    display: flex; flex-wrap: wrap; gap: 4px 18px;
    font-size: 8.5pt; color: #444; border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 18px;
  }

  /* Section */
  .section { margin-bottom: 18px; }
  .section-title {
    font-size: 10pt; font-weight: bold; text-transform: uppercase; letter-spacing: 2px;
    color: #111; border-bottom: 1px solid #bbb; padding-bottom: 3px; margin-bottom: 8px;
  }

  /* Summary */
  .summary-text { font-size: 9.5pt; color: #333; }

  /* Skills */
  .skills-list { font-size: 9.5pt; color: #222; }

  /* Experience */
  .exp-row { display: flex; justify-content: space-between; margin-bottom: 2px; }
  .exp-title { font-weight: bold; font-size: 10pt; }
  .exp-company { font-size: 9pt; color: #555; }
  .exp-date { font-size: 8.5pt; color: #777; }
  .bullet { padding-left: 14px; position: relative; font-size: 9pt; color: #333; margin-top: 2px; }
  .bullet::before { content: '–'; position: absolute; left: 2px; }

  /* Education */
  .edu-degree { font-weight: bold; font-size: 9.5pt; }
  .edu-school { font-size: 9pt; color: #555; }
  .edu-meta { font-size: 8pt; color: #777; }

  /* Projects */
  .proj-name { font-weight: bold; font-size: 9.5pt; }
  .proj-desc { font-size: 9pt; color: #444; }
  .proj-tags { font-size: 8pt; color: #777; }

  .section-entry { margin-bottom: 12px; }
  .footer { text-align: center; font-size: 7.5pt; color: #aaa; margin-top: 30px; }
</style>
</head>
<body>

<!-- Name & Contact -->
<div class="name">{{ $personal['full_name'] ?? 'Your Name' }}</div>
<div class="role">{{ $targetRole }}</div>
<div class="contact-bar">
  @if(!empty($personal['email'])) <span>{{ $personal['email'] }}</span> @endif
  @if(!empty($personal['phone'])) <span>{{ $personal['phone'] }}</span> @endif
  @if(!empty($personal['location'])) <span>{{ $personal['location'] }}</span> @endif
  @if(!empty($personal['linkedin'])) <span>{{ $personal['linkedin'] }}</span> @endif
  @if(!empty($personal['github'])) <span>{{ $personal['github'] }}</span> @endif
</div>

@if(!empty($summary))
<div class="section">
  <div class="section-title">Summary</div>
  <p class="summary-text">{{ $summary }}</p>
</div>
@endif

@if(!empty($skills))
<div class="section">
  <div class="section-title">Skills</div>
  <div class="skills-list">{{ implode(' · ', $skills) }}</div>
</div>
@endif

@if(!empty($experience))
<div class="section">
  <div class="section-title">Experience</div>
  @foreach($experience as $exp)
  <div class="section-entry">
    <div class="exp-row">
      <div>
        <span class="exp-title">{{ $exp['job_title'] ?? '' }}</span>
        @if(!empty($exp['company'])) <span class="exp-company">, {{ $exp['company'] }}</span> @endif
      </div>
      <span class="exp-date">{{ $exp['start_date'] ?? '' }}{{ !empty($exp['end_date']) ? ' – '.$exp['end_date'] : '' }}</span>
    </div>
    @foreach($exp['bullets'] ?? [] as $b)
      <div class="bullet">{{ $b }}</div>
    @endforeach
  </div>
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

@if(!empty($projects))
<div class="section">
  <div class="section-title">Projects</div>
  @foreach($projects as $p)
  <div class="section-entry">
    <div class="proj-name">{{ $p['name'] ?? '' }}</div>
    @if(!empty($p['description'])) <div class="proj-desc">{{ $p['description'] }}</div> @endif
    @if(!empty($p['technologies'])) <div class="proj-tags">{{ implode(', ', $p['technologies']) }}</div> @endif
  </div>
  @endforeach
</div>
@endif

@if(!empty($certifications))
<div class="section">
  <div class="section-title">Certifications</div>
  @foreach($certifications as $cert)
    <div>{{ $cert['name'] ?? '' }} @if(!empty($cert['date'])) · {{ $cert['date'] }} @endif</div>
  @endforeach
</div>
@endif

@if(!empty($languages))
<div class="section">
  <div class="section-title">Languages</div>
  <div>{{ implode(' · ', $languages) }}</div>
</div>
@endif

<div class="footer">Alumni Compass Platform · AI-Optimized Curriculum Vitae · ATS-Friendly</div>
</body>
</html>
