<?php
require_once 'config.php';
require_once 'db.php';
require_once 'includes/functions.php';

$pageTitle = 'AI Benchmark Leaderboard — ' . SITE_NAME;
$pageDesc  = 'March 2026 AI model rankings — GPQA Diamond, AIME 2025, SWE-bench, HLE, FrontierMath and more.';
include 'includes/header.php';
?>

<style>
.bm-hero{text-align:center;padding:3rem 1rem 2rem}
.bm-hero h1{font-family:'Syne',sans-serif;font-size:clamp(1.8rem,4vw,3rem);font-weight:900;color:#fff;margin-bottom:.5rem;line-height:1.1}
.bm-hero h1 span{background:linear-gradient(135deg,#00E5FF,#7B2FFF,#FF3CAC);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.bm-tab{padding:.5rem 1.25rem;border-radius:8px;font-size:.82rem;font-weight:600;cursor:pointer;border:1px solid rgba(255,255,255,.12);background:transparent;color:#64748b;transition:all .2s}
.bm-tab.on{background:rgba(0,229,255,.12);border-color:rgba(0,229,255,.4);color:#00E5FF}
.bm-table{width:100%;border-collapse:collapse;font-size:.82rem}
.bm-table th{padding:.75rem .875rem;text-align:left;font-size:.68rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.06em;border-bottom:1px solid rgba(255,255,255,.08);background:rgba(0,0,0,.2);white-space:nowrap}
.bm-table th.c{text-align:center}
.bm-table td{padding:.7rem .875rem;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle}
.bm-table td.c{text-align:center;font-family:'JetBrains Mono',monospace;font-weight:700}
.bm-table tr:hover td{background:rgba(255,255,255,.02)}
.cat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem}
.cat-card{background:#0D1526;border:1px solid rgba(255,255,255,.07);border-radius:14px;padding:1.25rem}
.radar-chip{display:inline-flex;align-items:center;padding:.35rem .875rem;border-radius:20px;font-size:.75rem;font-weight:600;border:1px solid rgba(255,255,255,.12);cursor:pointer;background:rgba(255,255,255,.05);color:#94a3b8;transition:all .2s;margin:.2rem}
.flag{font-size:.85rem;}
</style>

<div class="page-content">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

<div class="bm-hero">
    <div style="display:inline-flex;align-items:center;gap:.5rem;background:rgba(0,229,255,.08);border:1px solid rgba(0,229,255,.2);border-radius:20px;padding:.3rem .875rem;font-size:.7rem;font-weight:700;color:#00E5FF;letter-spacing:.08em;margin-bottom:1rem;">📊 MARCH 2026 DATA</div>
    <h1>AI Model <span>Benchmark</span> Leaderboard</h1>
    <p style="color:#64748b;font-size:.9rem;margin:.625rem 0 1rem;">Real benchmark scores from independent evaluations · Updated March 25, 2026</p>
    <div style="display:flex;align-items:center;justify-content:center;gap:.625rem;flex-wrap:wrap;">
        <a href="https://llm-stats.com" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:.375rem;background:rgba(0,229,255,.07);border:1px solid rgba(0,229,255,.2);border-radius:20px;padding:.3rem .875rem;font-size:.7rem;color:#00E5FF;font-weight:600;text-decoration:none;">🔗 llm-stats.com ↗</a>
        <a href="https://epoch.ai" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:.375rem;background:rgba(123,47,255,.07);border:1px solid rgba(123,47,255,.2);border-radius:20px;padding:.3rem .875rem;font-size:.7rem;color:#A78BFA;font-weight:600;text-decoration:none;">🔗 Epoch AI ↗</a>
        <a href="https://scale.com/leaderboard" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:.375rem;background:rgba(255,60,172,.07);border:1px solid rgba(255,60,172,.2);border-radius:20px;padding:.3rem .875rem;font-size:.7rem;color:#FF3CAC;font-weight:600;text-decoration:none;">🔗 Scale AI ↗</a>
    </div>
</div>

<!-- Stats bar -->
<div id="statsBar" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.75rem;margin-bottom:1.5rem;"></div>

<!-- Tabs -->
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1.5rem;">
    <button class="bm-tab" data-view="leaderboard">🏆 Leaderboard</button>
    <button class="bm-tab" data-view="categories">📊 By Benchmark</button>
    <button class="bm-tab" data-view="table">📋 Full Table</button>
    <button class="bm-tab" data-view="radar">🕸️ Radar</button>
</div>

<div id="bm-leaderboard" class="bm-view" style="display:none;"></div>
<div id="bm-categories"  class="bm-view" style="display:none;"></div>
<div id="bm-table"       class="bm-view" style="display:none;"></div>
<div id="bm-radar"       class="bm-view" style="display:none;"></div>

<div style="text-align:center;padding:1.5rem 0 .5rem;margin-top:2rem;border-top:1px solid rgba(255,255,255,.05);">
    <span style="font-size:.72rem;color:#334155;">Scores from Epoch AI, Scale AI & llm-stats.com · March 2026 · Independently verified benchmarks only</span>
</div>
</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
// ============================================================
// REAL BENCHMARK DATA — March 2026
// Sources: llm-stats.com, epoch.ai, scale.com/leaderboard
// Benchmarks:
//   gpqa   = GPQA Diamond (PhD science reasoning, %)
//   aime   = AIME 2025 (competition math, %)
//   swe    = SWE-bench Verified (real GitHub issues, %)
//   hle    = Humanity's Last Exam (expert knowledge, %)
//   fm     = FrontierMath (expert math, %)
//   coding = Code Arena Elo normalized to 0-100
// null = not evaluated
// ============================================================
var MODELS = [
  {n:"Claude Opus 4.6",      p:"anthropic", f:"🇺🇸", gpqa:91.3, aime:99.8, swe:80.8, hle:53.1, fm:null, coding:95.2, released:"Feb 2026"},
  {n:"Gemini 3.1 Pro",       p:"google",    f:"🇺🇸", gpqa:94.3, aime:null, swe:80.6, hle:51.4, fm:26.3, coding:88.3, released:"Feb 2026"},
  {n:"GPT-5.4",              p:"openai",    f:"🇺🇸", gpqa:92.8, aime:null, swe:73.3, hle:null,  fm:47.6, coding:79.3, released:"Mar 2026"},
  {n:"GPT-5.2",              p:"openai",    f:"🇺🇸", gpqa:92.4, aime:100,  swe:80.0, hle:27.8,  fm:40.3, coding:71.7, released:"Dec 2025"},
  {n:"Gemini 3 Pro",         p:"google",    f:"🇺🇸", gpqa:91.9, aime:100,  swe:76.2, hle:null,  fm:null, coding:75.2, released:"Nov 2025"},
  {n:"Gemini 3 Flash",       p:"google",    f:"🇺🇸", gpqa:90.4, aime:99.7, swe:78.0, hle:null,  fm:null, coding:75.1, released:"Dec 2025"},
  {n:"Claude Sonnet 4.6",    p:"anthropic", f:"🇺🇸", gpqa:89.9, aime:79.6, swe:79.6, hle:49.0,  fm:null, coding:65.2, released:"Feb 2026"},
  {n:"Kimi K2.5",            p:"moonshot",  f:"🇨🇳", gpqa:87.6, aime:96.1, swe:76.8, hle:50.2,  fm:null, coding:68.9, released:"Jan 2026"},
  {n:"Claude Opus 4.5",      p:"anthropic", f:"🇺🇸", gpqa:87.0, aime:80.9, swe:80.9, hle:62.3,  fm:null, coding:75.3, released:"Nov 2025"},
  {n:"GLM-5",                p:"zhipu",     f:"🇨🇳", gpqa:null, aime:null, swe:77.8, hle:null,  fm:null, coding:76.2, released:"Feb 2026"},
  {n:"GPT-5.1",              p:"openai",    f:"🇺🇸", gpqa:88.1, aime:94.0, swe:76.3, hle:null,  fm:26.7, coding:53.6, released:"Nov 2025"},
  {n:"Qwen3.5-397B",         p:"alibaba",   f:"🇨🇳", gpqa:88.4, aime:null, swe:76.4, hle:null,  fm:null, coding:57.8, released:"Feb 2026"},
  {n:"Claude Sonnet 4.5",    p:"anthropic", f:"🇺🇸", gpqa:83.4, aime:87.0, swe:null, hle:null,  fm:null, coding:52.5, released:"Sep 2025"},
  {n:"GPT-5",                p:"openai",    f:"🇺🇸", gpqa:null, aime:null, swe:null, hle:25.3,  fm:null, coding:null, released:"Aug 2025"},
  {n:"GLM-4.7",              p:"zhipu",     f:"🇨🇳", gpqa:85.7, aime:95.7, swe:73.8, hle:null,  fm:33.3, coding:49.0, released:"Dec 2025"},
  {n:"Claude Opus 4.1",      p:"anthropic", f:"🇺🇸", gpqa:80.9, aime:78.0, swe:74.5, hle:null,  fm:43.3, coding:48.9, released:"Aug 2025"},
  {n:"Kimi K2",              p:"moonshot",  f:"🇨🇳", gpqa:75.8, aime:null, swe:null, hle:null,  fm:null, coding:47.7, released:"Sep 2025"},
  {n:"Claude Opus 4",        p:"anthropic", f:"🇺🇸", gpqa:79.6, aime:75.5, swe:72.5, hle:null,  fm:39.2, coding:44.4, released:"May 2025"},
  {n:"MiniMax M2.5",         p:"minimax",   f:"🇨🇳", gpqa:null, aime:null, swe:80.2, hle:null,  fm:null, coding:45.4, released:"Feb 2026"},
  {n:"GLM-4.6",              p:"zhipu",     f:"🇨🇳", gpqa:81.0, aime:93.9, swe:68.0, hle:null,  fm:null, coding:54.4, released:"Sep 2025"},
  {n:"Llama 3.3 70B",        p:"meta",      f:"🇺🇸", gpqa:null, aime:null, swe:null, hle:null,  fm:null, coding:null, released:"Dec 2024"},
  {n:"GPT-4.5",              p:"openai",    f:"🇺🇸", gpqa:null, aime:null, swe:null, hle:null,  fm:null, coding:null, released:"Feb 2025"},
  {n:"DeepSeek-V3",          p:"deepseek",  f:"🇨🇳", gpqa:null, aime:null, swe:null, hle:null,  fm:null, coding:null, released:"Dec 2024"},
  {n:"Gemini 2.5 Pro",       p:"google",    f:"🇺🇸", gpqa:84.0, aime:92.0, swe:63.8, hle:18.8,  fm:null, coding:null, released:"Mar 2025"},
  {n:"o3",                   p:"openai",    f:"🇺🇸", gpqa:87.7, aime:96.7, swe:71.7, hle:null,  fm:null, coding:null, released:"Apr 2025"},
  {n:"Claude 3.7 Sonnet",    p:"anthropic", f:"🇺🇸", gpqa:84.8, aime:60.0, swe:70.3, hle:null,  fm:null, coding:null, released:"Feb 2025"},
  {n:"DeepSeek-R1",          p:"deepseek",  f:"🇨🇳", gpqa:71.5, aime:79.8, swe:49.2, hle:null,  fm:null, coding:null, released:"Jan 2025"},
];

// Compute overall score (average of available scores)
MODELS.forEach(function(m) {
    var cats = ['gpqa','aime','swe','hle','fm','coding'];
    var total=0, cnt=0;
    cats.forEach(function(c){ if(m[c]!=null){ total+=m[c]; cnt++; } });
    m.overall = cnt ? Math.round(total/cnt*10)/10 : 0;
});
MODELS.sort(function(a,b){ return b.overall-a.overall; });

var CATS   = ['gpqa','aime','swe','hle','fm','coding'];
var LABELS = {gpqa:'🔬 GPQA Diamond',aime:'🔢 AIME 2025',swe:'💻 SWE-bench',hle:'🧠 HLE',fm:'📐 FrontierMath',coding:'🏆 Code Arena'};
var DESCS  = {gpqa:'PhD-level science (bio, chem, physics)',aime:'Competition math problems',swe:'Real GitHub issue fixing',hle:"Humanity's Last Exam — expert knowledge",fm:'Expert-level mathematics',coding:'Code Arena Elo rating (normalized)'};
var COLORS = {gpqa:'#00E5FF',aime:'#FF9F1C',swe:'#00FF94',hle:'#7B2FFF',fm:'#FF3CAC',coding:'#F472B6'};
var PCOLS  = {openai:'#00E5FF',anthropic:'#FF9F1C',google:'#34A853',meta:'#1877F2',mistral:'#FF7000',deepseek:'#4D9FFF',moonshot:'#A78BFA',zhipu:'#F472B6',alibaba:'#FF6A00',minimax:'#00FF94',xai:'#e2e8f0'};

function pc(p){ return PCOLS[p]||'#64748b'; }
function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function sn(n){ return n.length>20?n.substring(0,18)+'…':n; }
function medal(i){ return i===0?'🥇':i===1?'🥈':i===2?'🥉':'<span style="font-family:\'JetBrains Mono\',monospace;font-size:.72rem;color:#475569;">#'+(i+1)+'</span>'; }
function fmtScore(v){ return v!=null?v.toFixed(1)+'%':'<span style="color:#334155;">—</span>'; }

// Stats bar
(function(){
    var t=MODELS[0];
    var evaluated = MODELS.filter(function(m){ return m.overall>0; }).length;
    [{l:'Models',v:MODELS.length,c:'#00E5FF',i:'🏆'},
     {l:'Benchmarks',v:CATS.length,c:'#7B2FFF',i:'📊'},
     {l:'Top Model',v:sn(t.n),c:'#FF9F1C',i:'🥇'},
     {l:'Updated',v:'Mar 2026',c:'#00FF94',i:'📅'},
    ].forEach(function(x){
        var d=document.getElementById('statsBar');
        d.innerHTML+='<div style="background:#0D1526;border:1px solid rgba(255,255,255,.07);border-radius:12px;padding:.875rem;text-align:center;">'
            +'<div style="font-size:1rem;margin-bottom:.2rem;">'+x.i+'</div>'
            +'<div style="font-family:\'JetBrains Mono\',monospace;font-size:1.1rem;font-weight:800;color:'+x.c+';">'+x.v+'</div>'
            +'<div style="font-size:.62rem;color:#475569;text-transform:uppercase;letter-spacing:.05em;margin-top:.15rem;">'+x.l+'</div>'
            +'</div>';
    });
})();

// VIEW SWITCHER
function showView(v){
    document.querySelectorAll('.bm-view').forEach(function(e){ e.style.display='none'; });
    document.querySelectorAll('.bm-tab').forEach(function(b){ b.className='bm-tab'+(b.getAttribute('data-view')===v?' on':''); });
    var el=document.getElementById('bm-'+v);
    if(!el) return;
    el.style.display='block';
    if(v==='leaderboard') renderLeaderboard();
    if(v==='categories')  renderCategories();
    if(v==='table')       renderTable();
    if(v==='radar')       renderRadar();
}

// LEADERBOARD
function renderLeaderboard(){
    var el=document.getElementById('bm-leaderboard');
    el.innerHTML='<div style="display:grid;gap:.625rem;">'
        +MODELS.map(function(m,i){
            var c=pc(m.p);
            var bars=CATS.map(function(cat){
                var cc=COLORS[cat]; var s=m[cat];
                return '<div title="'+LABELS[cat]+(s!=null?': '+s.toFixed(1)+'%':': N/A')+'">'
                    +'<div style="font-size:.56rem;color:#475569;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-bottom:2px;">'+LABELS[cat].replace(/^.{2}/,'')+'</div>'
                    +'<div style="background:#1e293b;border-radius:4px;height:5px;overflow:hidden;"><div style="height:100%;width:'+(s||0)+'%;background:'+cc+';border-radius:4px;"></div></div>'
                    +'<div style="font-size:.58rem;color:#94a3b8;margin-top:1px;">'+(s!=null?s.toFixed(1):'—')+'</div>'
                    +'</div>';
            }).join('');
            return '<div style="background:#0D1526;border:1px solid rgba(255,255,255,.06);border-radius:12px;padding:1rem 1.25rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;transition:border-color .2s;" onmouseover="this.style.borderColor=\''+c+'44\'" onmouseout="this.style.borderColor=\'rgba(255,255,255,.06)\'">'
                +'<div style="width:34px;text-align:center;flex-shrink:0;">'+medal(i)+'</div>'
                +'<div style="flex:1;min-width:160px;">'
                +'<div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.2rem;">'
                +'<span style="font-family:\'Syne\',sans-serif;font-weight:800;font-size:.95rem;color:#fff;">'+esc(m.n)+'</span>'
                +'<span class="flag">'+m.f+'</span>'
                +'</div>'
                +'<div style="display:flex;align-items:center;gap:.375rem;">'
                +'<span style="background:'+c+'15;border:1px solid '+c+'30;color:'+c+';padding:1px 7px;border-radius:4px;font-size:.62rem;font-weight:700;text-transform:capitalize;">'+m.p+'</span>'
                +'<span style="font-size:.65rem;color:#334155;">'+m.released+'</span>'
                +'</div></div>'
                +'<div style="flex:2;min-width:280px;display:grid;grid-template-columns:repeat(3,1fr);gap:.375rem;">'+bars+'</div>'
                +'<div style="text-align:center;min-width:64px;flex-shrink:0;">'
                +'<div style="font-family:\'JetBrains Mono\',monospace;font-size:1.4rem;font-weight:800;color:'+c+';">'+m.overall.toFixed(1)+'</div>'
                +'<div style="font-size:.58rem;color:#475569;text-transform:uppercase;letter-spacing:.05em;">Avg %</div>'
                +'</div></div>';
        }).join('')+'</div>';
}

// CATEGORIES
function renderCategories(){
    var el=document.getElementById('bm-categories');
    el.innerHTML='<div class="cat-grid">'+CATS.map(function(cat){
        var cc=COLORS[cat]; var lbl=LABELS[cat]; var desc=DESCS[cat];
        var sorted=MODELS.filter(function(m){ return m[cat]!=null; })
            .sort(function(a,b){ return b[cat]-a[cat]; }).slice(0,8);
        if(!sorted.length) return '';
        var maxS=sorted[0][cat];
        return '<div class="cat-card">'
            +'<h3 style="font-family:\'Syne\',sans-serif;font-size:.9rem;font-weight:800;color:#fff;margin-bottom:.375rem;">'
            +'<span style="background:'+cc+'18;border:1px solid '+cc+'33;border-radius:6px;padding:2px 10px;color:'+cc+';">'+lbl+'</span></h3>'
            +'<div style="font-size:.72rem;color:#475569;margin-bottom:.875rem;">'+desc+'</div>'
            +sorted.map(function(m,i){
                var s=m[cat]; var bar=maxS>0?(s/maxS)*100:0; var med=i<3?['🥇','🥈','🥉'][i]:'';
                return '<div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem;">'
                    +'<div style="width:16px;text-align:center;font-size:.75rem;flex-shrink:0;">'+med+'</div>'
                    +'<div style="font-size:.78rem;color:#e2e8f0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;" title="'+esc(m.n)+'">'
                    +esc(sn(m.n))+' <span class="flag" style="font-size:.7rem;">'+m.f+'</span></div>'
                    +'<div style="width:80px;background:#1e293b;border-radius:6px;height:14px;overflow:hidden;flex-shrink:0;">'
                    +'<div style="height:100%;width:'+bar+'%;background:linear-gradient(90deg,'+cc+','+cc+'88);border-radius:6px;"></div></div>'
                    +'<div style="font-family:\'JetBrains Mono\',monospace;font-size:.75rem;font-weight:700;color:'+cc+';width:42px;text-align:right;flex-shrink:0;">'+s.toFixed(1)+'%</div>'
                    +'</div>';
            }).join('')+'</div>';
    }).join('')+'</div>';
}

// FULL TABLE
function renderTable(){
    var el=document.getElementById('bm-table');
    var head='<tr><th>#</th><th>Model</th><th>Origin</th><th>Provider</th><th>Released</th>'
        +CATS.map(function(c){ return '<th class="c" style="font-size:.65rem;">'+LABELS[c].replace(/^.{2}/,'')+'</th>'; }).join('')
        +'<th class="c" style="color:#00E5FF;">Avg</th></tr>';
    var body=MODELS.map(function(m,i){
        var c=pc(m.p);
        return '<tr>'
            +'<td style="font-size:.75rem;color:#475569;">'+medal(i)+'</td>'
            +'<td style="font-weight:700;color:#e2e8f0;white-space:nowrap;">'+esc(m.n)+'</td>'
            +'<td style="font-size:1rem;">'+m.f+'</td>'
            +'<td><span style="background:'+c+'12;border:1px solid '+c+'30;color:'+c+';font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:4px;text-transform:capitalize;">'+m.p+'</span></td>'
            +'<td style="color:#475569;font-size:.75rem;white-space:nowrap;">'+m.released+'</td>'
            +CATS.map(function(cat){
                var s=m[cat]; var cc=COLORS[cat];
                return '<td class="c" style="color:'+cc+';">'+(s!=null?s.toFixed(1)+'%':'<span style="color:#334155;">—</span>')+'</td>';
            }).join('')
            +'<td class="c" style="font-size:.92rem;font-weight:800;color:'+c+';">'+m.overall.toFixed(1)+'</td></tr>';
    }).join('');
    el.innerHTML='<div style="background:#0D1526;border:1px solid rgba(255,255,255,.07);border-radius:16px;overflow:hidden;"><div style="overflow-x:auto;">'
        +'<table class="bm-table"><thead>'+head+'</thead><tbody>'+body+'</tbody></table></div></div>';
}

// RADAR
var radarSel=[]; var radarChart=null;
function renderRadar(){
    var el=document.getElementById('bm-radar');
    var hasScores=MODELS.filter(function(m){ return m.overall>0; });
    el.innerHTML='<div style="background:#0D1526;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:1.5rem;">'
        +'<div style="font-size:.75rem;font-weight:700;color:#64748b;margin-bottom:.75rem;text-transform:uppercase;letter-spacing:.05em;">Select models to compare (max 4):</div>'
        +'<div id="radarChips" style="margin-bottom:1.25rem;">'
        +hasScores.slice(0,20).map(function(m){ return '<button class="radar-chip" data-name="'+esc(m.n)+'">'+esc(m.n)+' '+m.f+'</button>'; }).join('')
        +'</div><canvas id="radarCanvas" height="380"></canvas></div>';

    document.querySelectorAll('.radar-chip').forEach(function(chip){
        chip.addEventListener('click',function(){
            var name=this.getAttribute('data-name');
            var m=MODELS.find(function(x){ return x.n===name; });
            if(!m) return;
            var idx=radarSel.findIndex(function(x){ return x.n===name; });
            var c=pc(m.p);
            if(idx>-1){
                radarSel.splice(idx,1);
                this.style.background='rgba(255,255,255,.05)'; this.style.borderColor='rgba(255,255,255,.12)'; this.style.color='#94a3b8';
            } else {
                if(radarSel.length>=4) return;
                radarSel.push(m);
                this.style.background=c+'22'; this.style.borderColor=c+'66'; this.style.color=c;
            }
            drawRadar();
        });
    });
    var chips=document.querySelectorAll('.radar-chip');
    [0,1,2].forEach(function(i){ if(chips[i]) chips[i].click(); });
}

function drawRadar(){
    var ctx=document.getElementById('radarCanvas');
    if(!ctx) return;
    if(radarChart){ radarChart.destroy(); radarChart=null; }
    if(!radarSel.length) return;
    radarChart=new Chart(ctx.getContext('2d'),{
        type:'radar',
        data:{
            labels:CATS.map(function(c){ return LABELS[c]; }),
            datasets:radarSel.map(function(m){
                var c=pc(m.p);
                return {label:m.n+' '+m.f,
                    data:CATS.map(function(cat){ return m[cat]||0; }),
                    borderColor:c,backgroundColor:c+'22',borderWidth:2,pointBackgroundColor:c,pointRadius:4};
            })
        },
        options:{responsive:true,
            scales:{r:{min:0,max:100,
                grid:{color:'rgba(255,255,255,.06)'},angleLines:{color:'rgba(255,255,255,.06)'},
                pointLabels:{color:'#94a3b8',font:{size:11}},
                ticks:{color:'#475569',backdropColor:'transparent',stepSize:20}}},
            plugins:{legend:{labels:{color:'#94a3b8',font:{size:12}}}}}
    });
}

document.querySelectorAll('.bm-tab').forEach(function(b){
    b.addEventListener('click',function(){ showView(this.getAttribute('data-view')); });
});
showView('leaderboard');
</script>
<?php include 'includes/footer.php'; ?>
