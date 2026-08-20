const CHART_WINDOW_MODE = new URLSearchParams(location.search).get("chartWindow")==="1";
let API_KEY = "";
let MASSIVE_KEY = "";
let DEMO_MODE = false;
let spyPrice  = null, spyPrevClose = null, chain = [];
let chainRequestId = 0;
let spyWS = null, wsAlive = false, wsReconnTimer = null;
let spyNbbo = {bid:null,ask:null,ts:0};
let spyOutlierCandidate = null;
let rejectedSpyTicks = 0;
let chartReconcileTimer = null;
// ── massive.com options WS state
let massiveWS = null, massiveAlive = false, massiveReconnTimer = null;
let massiveSubs = new Set();        // currently-subscribed OCC tickers (no "T." prefix)
let massiveTradeCount = 0;          // lifetime trade counter for status
let massiveQuoteCount = 0;          // lifetime live option quote counter
let tapeRenderTimer = null;         // debounce for streaming renders
let wsRangeDollars = +(localStorage.getItem("ws_range_dollars") ?? 10);  // 0 = no filter
let wsDebugOn = false;              // debug panel toggle
let wsDebugLog = [];                // last 20 frames for debug view
let ctFilter  = "all", sortField = "time";
let tapePremiumMin = +(localStorage.getItem("tape_premium_min") || 0);
let tapeViewMode = localStorage.getItem("tape_view_mode") || "grouped";
const TAPE_RAW_MAX = 20000;
const TAPE_PERSIST_MAX = 6000;
const TAPE_RETENTION_MS = 30 * 60 * 1000;
const TAPE_CLEANUP_INTERVAL_MS = 5000;
const TAPE_STORE_KEY_PREFIX = "options_swift_flow_tape_v2";
let tapeStatusFilter = localStorage.getItem("tape_status_filter") || "all";
if(tapeStatusFilter==="archived") tapeStatusFilter="all";
let tapePersistTimer = null;
let tapeRetentionTimer = null;
const TAPE_RENDER_MAX = 200;
let tapePage = 0; // 0 = newest page; older pages remain accessible without rendering the whole session
const TAPE_GROUP_REBUILD_MS = 750;
const CANDLE_FLOW_MIN_PREMIUM = 200000;
const FLOW_MARK_PREMIUM_LEVELS = new Set([200000,300000,400000,500000]);
let chartFlowMinPremium = +(localStorage.getItem("options_swift_chart_flow_min")||200000);
if(!FLOW_MARK_PREMIUM_LEVELS.has(chartFlowMinPremium))chartFlowMinPremium=200000;
const CHART_FLOW_DB_NAME = "options-swift-chart-flow-v1";
const CHART_FLOW_DB_STORE = "orders";
const CHART_FLOW_FALLBACK_KEY = "options_swift_chart_flow_history_v1";
const CHART_FLOW_RETENTION_MS = 30 * 24 * 60 * 60 * 1000;
const CHART_FLOW_MAX = 5000;
let tapeGroupedCache = [];
let tapeGroupedCacheAt = 0;
let tapeGroupedDirty = true;
let tapeRecoveredArchiveCount = 0;
const TAPE_SPLIT_PRINT_WINDOW_MS = 125;
const TAPE_SWEEP_WINDOW_MS = 500;
const TAPE_CLUSTER_WINDOW_MS = 5000;
let autoRef   = true, arTimer = null;
let chartSpy  = null, chartStrike = null;
let strikeChartSignature = "", strikeChartNeedsPaint = false;
let tvChart=null,tvVolumeChart=null,tvCandles=null,tvVolume=null,tvFlowVolume=null,tvVwap=null,tvEma7=null,tvEma9=null,tvEma21=null,tvEma200=null,tvBbUpper=null,tvBbMiddle=null,tvBbLower=null;
let tvBars=[],tvDisplayBars=[],tvTimeframe=1,tvLoadedTf=null,tvLoading=false,tvResizeObserver=null,tvPriceLines=[];
let tvFlowLabelFrame=null;
let chartFlowOrders=[],chartFlowDbPromise=null,chartFlowArchiveTimer=null,chartFlowArchiveLoaded=false;
let chartExternalWindow=null,chartWindowSyncTimer=null,chartWindowCloseTimer=null;
let chartWindowTickTimer=null,chartWindowPendingPrice=null,chartWindowFlowSyncTimer=null,chartWindowFlowSignature="";
let tvChartMode=localStorage.getItem("options_swift_chart_mode")==="heikin"?"heikin":"candles";
let liveWallLevels={callPremium:null,putPremium:null,callPressure:null,putPressure:null,callGex:null,putGex:null};
const tvStudies={vwap:true,ema7:true,ema9:true,ema21:true,ema200:true,bb:true,levels:true,flow:true};
const tvColors={vwap:"#38bdf8",ema7:"#84cc16",ema9:"#facc15",ema21:"#a78bfa",ema200:"#f97316",bb:"#22d3ee"};
let tapePrints = [];   // accumulated intraday prints [{ts,side,strike,price,size,prem,iv,delta,isNew}]
let pressurePrints = []; // individual WS prints enriched with live NBBO direction
let pressurePrintIds = new Set();
let optionQuoteMap = new Map(); // OCC ticker → latest live NBBO
let seenOptionTradeKeys = new Set(); // distinct WS prints, including same-millisecond executions
let seenOptionTradeQueue = [];
let prevSnaps  = {};   // keyed by strike_type → last seen sip_timestamp
let isFirstLoad = true;
const PRESSURE_FILTER_LEVELS = new Set([0,75000,100000,150000,200000,300000,400000,500000]);
let pressureMinPremium = +(localStorage.getItem("spy_pressure_min_premium") ?? 100000);
if(!PRESSURE_FILTER_LEVELS.has(pressureMinPremium)) pressureMinPremium = 100000;
const PRESSURE_WINDOW_MS = 30 * 60 * 1000;
const PRESSURE_RETENTION_MS = 35 * 60 * 1000;
const PRESSURE_MEMORY_MAX = 20000;
const PRESSURE_STORE_MAX = 2500;
const PRESSURE_RENDER_MAX = 200;
const PRESSURE_STORE_KEY_PREFIX = "spy_pressure_prints_v5";
const PRESSURE_CHANNEL_NAME = "spy-flow-pressure-v4";
const pressureInstanceId = globalThis.crypto?.randomUUID?.() || `${Date.now()}-${Math.random()}`;
let pressurePersistTimer = null;
let pressureQuoteRenderTimer = null;
let pressureChannel = null;
const CANCELED_OPTION_CONDITIONS = new Set([201,203,205,207]);
const LATE_OPTION_CONDITIONS = new Set([202,204,206,208]);
const MULTILEG_OPTION_CONDITIONS = new Set([232,233,234,235,236,237,238,239,240,241,242,243,244,245,246,247]);

// ─── formatters ───────────────────────────────────────────────────────────────
const fD  = v => v==null?"—":v>=1e6?`$${(v/1e6).toFixed(2)}M`:v>=1e3?`$${(v/1e3).toFixed(1)}K`:`$${Number(v).toFixed(2)}`;
const fN  = v => v==null?"—":v>=1e6?`${(v/1e6).toFixed(1)}M`:v>=1e3?`${(v/1e3).toFixed(0)}K`:String(v);
const fP  = v => `${(v*100).toFixed(1)}%`;
const fNS = v => v>=1e6?`${(v/1e6).toFixed(2)}M`:v>=1e3?`${(v/1e3).toFixed(1)}K`:v.toFixed(0);
const rowP= c => (c.last_trade?.price??c.last_quote?.midpoint??0)*(c.day?.volume??0)*100;

// Tape formatters — Polygon sip_timestamp is nanoseconds
const MARKET_TIME_ZONE = "America/New_York";
function marketZoneName(date=new Date()){
  const parts=new Intl.DateTimeFormat("en-US",{timeZone:MARKET_TIME_ZONE,timeZoneName:"short"}).formatToParts(date);
  return parts.find(p=>p.type==="timeZoneName")?.value || "ET";
}
function formatMarketTime(date, includeZone=false, includeSeconds=true){
  const opts={timeZone:MARKET_TIME_ZONE,hour12:false,hour:"2-digit",minute:"2-digit"};
  if(includeSeconds) opts.second="2-digit";
  const value=new Intl.DateTimeFormat("en-US",opts).format(date);
  return includeZone ? `${value} ${marketZoneName(date)}` : value;
}
function chartTimeDate(time){
  if(typeof time==="number") return new Date(time*1000);
  if(time && typeof time==="object" && "year" in time) return new Date(Date.UTC(time.year,(time.month||1)-1,time.day||1));
  return new Date(time);
}
function formatChartHoverTime(time){
  const date=chartTimeDate(time);
  const day=new Intl.DateTimeFormat("en-US",{timeZone:MARKET_TIME_ZONE,month:"2-digit",day:"2-digit",year:"numeric"}).format(date);
  return `${day} ${formatMarketTime(date,false,false)} ${marketZoneName(date)}`;
}
// Tape formatters — Massive/Polygon SIP timestamps are nanoseconds.
// Every visible market timestamp is normalized to New York time (EDT/EST automatically).
const fT = ns => ns ? formatMarketTime(new Date(ns/1e6)) : "——:——:——";
const fTET = ns => ns ? `${formatMarketTime(new Date(ns/1e6))} ${marketZoneName(new Date(ns/1e6))}` : "—";
const fTS = ns => ns ? new Date(ns/1e6).getTime() : 0;

function pressureFilterLabel(value=pressureMinPremium){
  return value===0 ? "ALL PRINTS" : `≥ $${value/1000}K`;
}

function setPressurePremiumFilter(value,broadcast=true){
  const next = +value;
  if(!PRESSURE_FILTER_LEVELS.has(next)) return;
  pressureMinPremium = next;
  localStorage.setItem("spy_pressure_min_premium",String(next));
  const select = document.getElementById("pressure-premium-filter");
  if(select && +select.value!==next) select.value=String(next);
  const title = document.getElementById("pressure-title");
  if(title) title.textContent = `INDIVIDUAL ORDER PRESSURE (${pressureFilterLabel(next)})`;
  renderPressureTape();
  if(broadcast && pressureChannel){
    try { pressureChannel.postMessage({type:"filter",source:pressureInstanceId,value:next}); } catch(_){}
  }
}

function normalizePressureRecord(raw){
  if(!raw || typeof raw!=="object") return null;
  const ts=+raw.ts,price=+raw.price,size=+raw.size,prem=+raw.prem,strike=+raw.strike;
  if(!Number.isFinite(ts)||!Number.isFinite(price)||!Number.isFinite(size)||!Number.isFinite(prem)||!Number.isFinite(strike)) return null;
  if(ts<=0||price<=0||size<=0||prem<0) return null;
  const expiration=isValidExpiry(raw.expiration)?raw.expiration:getSelectedExpiry();
  const side=raw.side==="call"?"call":raw.side==="put"?"put":null;
  if(!side) return null;
  const direction=["BULLISH","BEARISH","UNCLEAR"].includes(raw.direction)?raw.direction:"UNCLEAR";
  const allowedExec=["ASK BUY","BID SELL","MID / UNCLEAR","MULTI-LEG","LATE PRINT","NO NBBO","STALE NBBO"];
  const allowedQuality=["LIVE NBBO","ISO","MULTI-LEG","LATE","NO LIVE NBBO","STALE QUOTE"];
  const execution=allowedExec.includes(raw.execution)?raw.execution:"MID / UNCLEAR";
  const quality=allowedQuality.includes(raw.quality)?raw.quality:"NO LIVE NBBO";
  const bid=raw.bid==null?null:+raw.bid;
  const ask=raw.ask==null?null:+raw.ask;
  const conditions=Array.isArray(raw.conditions)?raw.conditions.map(Number).filter(Number.isFinite).slice(0,8):[];
  const id=String(raw.id||`${side}:${strike}:${ts}:${price}:${size}`).slice(0,180);
  const sym=typeof raw.sym==="string"?raw.sym.slice(0,80):"";
  return {
    id,sym,ts,expiration,side,strike,price,size,prem,direction,execution,quality,
    bid:Number.isFinite(bid)?bid:null,
    ask:Number.isFinite(ask)?ask:null,
    conditions
  };
}

function prunePressurePrints(){
  const cutoff=Date.now()-PRESSURE_RETENTION_MS;
  pressurePrints=pressurePrints
    .filter(p=>fTS(p.ts)>=cutoff)
    .sort((a,b)=>b.ts-a.ts)
    .slice(0,PRESSURE_MEMORY_MAX);
  pressurePrintIds=new Set(pressurePrints.map(p=>p.id));
}

function schedulePressurePersist(){
  if(pressurePersistTimer) return;
  pressurePersistTimer=setTimeout(()=>{
    pressurePersistTimer=null;
    persistPressurePrints();
  },1500);
}

function persistPressurePrints(expiry=getSelectedExpiry()){
  try{
    prunePressurePrints();
    localStorage.setItem(pressureStoreKey(expiry),JSON.stringify(pressurePrints.slice(0,PRESSURE_STORE_MAX)));
    const bg=document.getElementById("pressure-bg-status");
    if(bg){bg.textContent="● BACKGROUND BUFFER ON";bg.style.color="var(--green)";}
  }catch(_){
    const bg=document.getElementById("pressure-bg-status");
    if(bg){bg.textContent="● BUFFER STORAGE FULL";bg.style.color="var(--amber)";}
  }
}

function addPressurePrint(raw,{broadcast=false,persist=true}={}){
  const p=normalizePressureRecord(raw);
  if(!p || p.expiration!==getSelectedExpiry() || pressurePrintIds.has(p.id)) return false;
  pressurePrintIds.add(p.id);
  pressurePrints.unshift(p);
  if(pressurePrints.length>PRESSURE_MEMORY_MAX || fTS(pressurePrints.at(-1)?.ts)<Date.now()-PRESSURE_RETENTION_MS) prunePressurePrints();
  if(persist) schedulePressurePersist();
  if(broadcast && pressureChannel){
    try { pressureChannel.postMessage({type:"print",source:pressureInstanceId,record:p}); } catch(_){}
  }
  return true;
}

function loadPressurePrints(serialized=null){
  try{
    const raw=JSON.parse(serialized??localStorage.getItem(pressureStoreKey())??"[]");
    if(!Array.isArray(raw)) return;
    raw.forEach(p=>addPressurePrint(p,{broadcast:false,persist:false}));
    prunePressurePrints();
  }catch(_){}
}

function clearPressureState(broadcast=true){
  const expiration=getSelectedExpiry();
  pressurePrints=[];pressurePrintIds.clear();
  try { localStorage.removeItem(pressureStoreKey(expiration)); } catch(_){}
  if(broadcast && pressureChannel){
    try { pressureChannel.postMessage({type:"clear",source:pressureInstanceId,expiration}); } catch(_){}
  }
  renderPressureTape(true);
}

function resumePressureFlow(){
  loadPressurePrints();
  setPressurePremiumFilter(pressureMinPremium,false);
  renderPressureTape(true);
  if(MASSIVE_KEY){
    if(!massiveWS || massiveWS.readyState>=2) connectMassiveWS();
    else if(massiveAlive) syncMassiveSubs();
  }
}

function initPressureContinuity(){
  const select=document.getElementById("pressure-premium-filter");
  if(select) select.value=String(pressureMinPremium);
  loadPressurePrints();
  setPressurePremiumFilter(pressureMinPremium,false);

  if("BroadcastChannel" in globalThis){
    try{
      pressureChannel=new BroadcastChannel(PRESSURE_CHANNEL_NAME);
      pressureChannel.onmessage=e=>{
        const m=e.data||{};
        if(m.source===pressureInstanceId) return;
        if(m.type==="print" && addPressurePrint(m.record,{broadcast:false,persist:true}) && !document.hidden) renderPressureTape();
        if(m.type==="clear" && (!m.expiration || m.expiration===getSelectedExpiry())) clearPressureState(false);
        if(m.type==="filter") setPressurePremiumFilter(m.value,false);
      };
    }catch(_){pressureChannel=null;}
  }

  window.addEventListener("storage",e=>{
    if(e.key===pressureStoreKey()){
      if(e.newValue) loadPressurePrints(e.newValue);
      else clearPressureState(false);
      if(!document.hidden) renderPressureTape();
    }
    if(e.key==="spy_pressure_min_premium" && e.newValue!=null) setPressurePremiumFilter(+e.newValue,false);
  });
  document.addEventListener("visibilitychange",()=>{
    if(!document.hidden) resumePressureFlow();
  });
  window.addEventListener("focus",resumePressureFlow);
  window.addEventListener("pageshow",resumePressureFlow);
  window.addEventListener("pagehide",()=>persistPressurePrints());
}

// ─── tape accumulator ─────────────────────────────────────────────────────────
function diffAndAccumulate(contracts){
  const today = new Date().toDateString();
  let newCount = 0;
  // clear isNew flags on existing prints
  tapePrints.forEach(p=>p.isNew=false);

  contracts.forEach(c=>{
    const det = c.details||{};
    const lt  = c.last_trade;
    if(!lt?.sip_timestamp || !det.strike_price || !det.contract_type) return;
    const key = `${det.strike_price}_${det.contract_type}`;
    const prevTs = prevSnaps[key];
    if(prevTs === lt.sip_timestamp) return; // no new trade on this contract
    prevSnaps[key] = lt.sip_timestamp;
    if(isFirstLoad) return; // don't flood tape on first load

    // verify trade is from today
    const tradeDate = new Date(lt.sip_timestamp/1e6).toDateString();
    if(tradeDate !== today) return;

    const price = lt.price ?? 0;
    const size  = lt.size  ?? 1;
    const prem  = price * size * 100;
    tapePrints.unshift({
      ts:    lt.sip_timestamp,
      side:  det.contract_type,
      strike:det.strike_price,
      price, size, prem,
      iv:    c.implied_volatility,
      delta: c.greeks?.delta,
      isNew: true
    });
    newCount++;
  });

  isFirstLoad = false;
  // cap at 400, keep newest first
  tapePrints = tapePrints.sort((a,b)=>b.ts-a.ts).slice(0,TAPE_RAW_MAX);
  if(newCount){scheduleTapePersist();scheduleChartFlowArchive();}
  return newCount;
}

// ─── demo tape generator ──────────────────────────────────────────────────────
function genDemoTape(base=562.45){
  tapePrints=[];
  const now=Date.now();
  const open=new Date(); open.setHours(9,30,0,0);
  const elapsed=Math.max(60,(now-open.getTime())/1000);
  for(let i=0;i<90;i++){
    const secsAgo=Math.pow(Math.random(),1.5)*elapsed; // bias toward recent
    const ts=(now-secsAgo*1000)*1e6;
    const isC=Math.random()>.44;
    const dist=Math.ceil(Math.random()*12)*.5;
    const strike=Math.round((isC?base+dist:base-dist)*2)/2;
    const price=+((dist*.12+Math.random()*.8+.15)).toFixed(2);
    const size=Math.round(Math.exp(Math.random()*5)+5); // log-normal size distribution
    const prem=price*size*100;
    tapePrints.push({
      ts, side:isC?"call":"put", strike, price, size, prem,
      iv:+(0.18+dist*0.003+Math.random()*.08).toFixed(3),
      delta:isC?+(Math.random()*.45+.05).toFixed(2):-(Math.random()*.45+.05).toFixed(2),
      isNew:false
    });
  }
  tapePrints.sort((a,b)=>b.ts-a.ts);
}

function clearTape(){
  tapePrints=[];tapeGroupedCache=[];tapeGroupedCacheAt=0;tapeGroupedDirty=true;seenOptionTradeKeys.clear();seenOptionTradeQueue=[];prevSnaps={};isFirstLoad=true;
  const cutoff=Date.now()-TAPE_RETENTION_MS,expiry=getSelectedExpiry();
  chartFlowOrders=chartFlowOrders.filter(order=>order.expiration!==expiry||Number(order.ts)<cutoff);
  tapeRecoveredArchiveCount=0;
  try{localStorage.removeItem(tapeStoreKey());}catch(_){}
  clearPressureState(true);
  scheduleChartFlowArchive();
  const tapeMode=document.getElementById("tape-view-mode"); if(tapeMode) tapeMode.value=tapeViewMode;
  renderFlowTape();
  if(document.getElementById("tc-chart")?.classList.contains("on")) scheduleFlowCandleLabels();
}

// ─── tape row renderer ────────────────────────────────────────────────────────

function tapeStoreKey(expiry=getSelectedExpiry()){ return `${TAPE_STORE_KEY_PREFIX}:${expiry}`; }
function pruneTapePrints(now=Date.now()){
  const cutoff=now-TAPE_RETENTION_MS;
  const before=tapePrints.length;
  tapePrints=tapePrints.filter(p=>tapeTsMs(p?.ts)>=cutoff).slice(0,TAPE_RAW_MAX);
  const removed=before-tapePrints.length;
  if(removed>0){
    tapeGroupedCache=[];
    tapeGroupedCacheAt=0;
    tapeGroupedDirty=true;
  }
  return removed;
}
function expireFlowTape(render=true){
  const removed=pruneTapePrints();
  if(!removed) return 0;
  persistTape();
  if(render&&document.getElementById("tc-flow")?.classList.contains("on")){
    renderFlowTape();
  }else{
    const count=document.getElementById("rct");
    if(count) count.textContent=`${tapePrints.length} prints · rolling 30 min`;
  }
  if(document.getElementById("tc-chart")?.classList.contains("on")) scheduleFlowCandleLabels();
  return removed;
}
function startTapeRetentionWatch(){
  clearInterval(tapeRetentionTimer);
  expireFlowTape(true);
  tapeRetentionTimer=setInterval(()=>expireFlowTape(true),TAPE_CLEANUP_INTERVAL_MS);
}
function scheduleTapePersist(){
  if(tapePersistTimer) return;
  tapePersistTimer=setTimeout(()=>{tapePersistTimer=null;persistTape();},750);
}
function persistTape(expiry=getSelectedExpiry()){
  try{
    pruneTapePrints();
    const keep=tapePrints.slice(0,TAPE_PERSIST_MAX).map(p=>({...p,isNew:false}));
    localStorage.setItem(tapeStoreKey(expiry),JSON.stringify({savedAt:Date.now(),prints:keep}));
  }catch(e){ console.warn("Flow tape persistence skipped",e); }
}
function loadTape(){
  try{
    const raw=localStorage.getItem(tapeStoreKey());
    if(!raw) return;
    const parsed=JSON.parse(raw);
    const prints=Array.isArray(parsed?.prints)?parsed.prints:[];
    const cutoff=Date.now()-TAPE_RETENTION_MS;
    tapePrints=prints.filter(p=>tapeTsMs(p?.ts)>=cutoff).slice(0,TAPE_RAW_MAX);
    tapeGroupedDirty=true; tapeGroupedCacheAt=0;
    scheduleChartFlowArchive();
    if(document.getElementById("tc-chart")?.classList.contains("on")) scheduleFlowCandleLabels();
  }catch(e){ console.warn("Unable to restore flow tape",e); }
}
function setTapeStatusFilter(value){
  resetTapePage();
  tapeStatusFilter=["all","active","winner","loser","stale","possible_exit"].includes(value)?value:"all";
  localStorage.setItem("tape_status_filter",tapeStatusFilter);
  renderFlowTape();
}
function classifyTapeStatus(order, allOrders){
  const live=tapeEstimatedPnL(order);
  const laterOpposite=allOrders.some(other=>{
    if(other===order) return false;
    const ot=tapeTsMs(other.ts), tt=tapeTsMs(order.ts);
    if(ot<=tt || ot-tt>2*60*60*1000) return false;
    if(other.side!==order.side || Number(other.strike)!==Number(order.strike)) return false;
    if(!order.execution || !other.execution || order.execution===other.execution) return false;
    const ratio=Number(other.size||0)/Math.max(1,Number(order.size||0));
    return ratio>=0.5 && ratio<=1.5;
  });
  if(laterOpposite) return {key:"possible_exit",label:"POSSIBLE EXIT",color:"#fbbf24"};
  if(live.mark!=null && live.stale) return {key:"stale",label:"STALE QUOTE",color:"#fbbf24"};
  if(live.pnl>0) return {key:"winner",label:"WINNER",color:"#34d399"};
  if(live.pnl<0) return {key:"loser",label:"LOSER",color:"#f87171"};
  return {key:"active",label:"ACTIVE",color:"#60a5fa"};
}

function institutionalScore(order, contextOrders=[], liveOverride=null){
  const prem=Math.max(0,Number(order.prem||0));
  const size=Math.max(0,Number(order.size||0));
  const prints=Math.max(1,Number(order.printCount||1));
  const execution=String(order.execution||"");
  const quality=String(order.quality||"").toUpperCase();
  const live=liveOverride||tapeEstimatedPnL(order);
  let score=25;

  // Capital commitment: 0–25 points, saturating near $1M.
  if(prem>0){
    const scaled=(Math.log10(Math.max(10000,prem))-4)/(6-4);
    score+=Math.max(0,Math.min(1,scaled))*25;
  }
  // Contract size: 0–12 points, saturating near 1,000 contracts.
  score+=Math.max(0,Math.min(1,size/1000))*12;
  // Aggressive NBBO execution is stronger evidence than midpoint/unclear prints.
  if(execution==="ASK BUY"||execution==="BID SELL") score+=16;
  else if(execution.includes("BUY")||execution.includes("SELL")) score+=8;
  else score-=8;
  // Repeated/sweep-style prints add persistence evidence.
  score+=Math.min(10,Math.max(0,prints-1)*2.5);
  if(/SWEEP|SPLIT/.test(String(order.orderType||""))) score+=5;
  if(order.delta!=null && Number.isFinite(Number(order.delta))) score+=Math.min(5,Math.abs(Number(order.delta))*7);

  // Same-contract continuation and opposing flow within two hours.
  const tt=tapeTsMs(order.ts);
  let samePremium=0, oppositePremium=0;
  for(const other of contextOrders||[]){
    if(other===order || other.side!==order.side || Number(other.strike)!==Number(order.strike)) continue;
    const ot=tapeTsMs(other.ts);
    if(ot<=tt || ot-tt>2*60*60*1000) continue;
    if(!execution || !other.execution) continue;
    if(other.execution===execution) samePremium+=Number(other.prem||0);
    else if(other.execution!=="UNCLEAR") oppositePremium+=Number(other.prem||0);
  }
  if(samePremium>0) score+=Math.min(8,8*samePremium/Math.max(prem,samePremium));
  if(oppositePremium>0) score-=Math.min(22,22*oppositePremium/Math.max(prem,oppositePremium));

  if(live?.stale) score-=10;
  if(quality.includes("MULTI")||quality.includes("UNCLEAR")||quality.includes("LATE")) score-=10;
  if(live?.pct!=null && live.pct<-0.35) score-=6;
  if(live?.pct!=null && live.pct>0.25) score+=4;

  score=Math.round(Math.max(0,Math.min(100,score)));
  const label=score>=80?"HIGH":score>=60?"SOLID":score>=40?"MIXED":"LOW";
  const color=score>=80?"#34d399":score>=60?"#60a5fa":score>=40?"#fbbf24":"#f87171";
  return {score,label,color,samePremium,oppositePremium};
}

function institutionalScoreHtml(result){
  return `<span title="Flow-confidence estimate only — not proof that an institution opened or still holds the position" style="color:${result.color};font-size:9px;font-weight:900">${result.score}%</span>`;
}

function tapeExecutionDetails(p,live){
  const raw=String(p.execution||"").toUpperCase();
  const execution=raw==="ASK BUY"?"ASK BUY":raw==="BID SELL"?"BID SELL":raw==="MULTI-LEG"?"MULTI-LEG":raw==="LATE PRINT"?"LATE PRINT":raw==="NO NBBO"?"NO NBBO":raw==="STALE NBBO"?"STALE NBBO":"MID/UNCLEAR";
  let direction=["BULLISH","BEARISH","UNCLEAR"].includes(p.direction)?p.direction:"UNCLEAR";
  if(direction==="UNCLEAR"&&execution==="ASK BUY") direction=p.side==="call"?"BULLISH":"BEARISH";
  if(direction==="UNCLEAR"&&execution==="BID SELL") direction=p.side==="call"?"BEARISH":"BULLISH";
  const executionColor=execution==="ASK BUY"?"#34d399":execution==="BID SELL"?"#f87171":"#fbbf24";
  const directionColor=direction==="BULLISH"?"#34d399":direction==="BEARISH"?"#f87171":"#fbbf24";
  const directionGlyph=direction==="BULLISH"?"▲":direction==="BEARISH"?"▼":"◆";
  const exitSide=execution==="ASK BUY"?"BID":execution==="BID SELL"?"ASK":"";
  const exitText=exitSide&&live.exitPrice!=null?`${exitSide} $${live.exitPrice.toFixed(2)}${live.stale?"*":""}`:"—";
  const pnlRole=execution==="ASK BUY"?"buyer":execution==="BID SELL"?"seller":"unclassified trade";
  const pnlTitle=execution==="ASK BUY"
    ? `Estimated buyer P&L uses the current executable bid${live.exitPrice!=null?` ($${live.exitPrice.toFixed(2)})`:""}, not the midpoint mark.`
    : execution==="BID SELL"
      ? `Estimated seller P&L uses the current executable ask${live.exitPrice!=null?` ($${live.exitPrice.toFixed(2)})`:""}, not the midpoint mark.`
      : "P&L is unavailable because the execution could not be classified as an ask buy or bid sell.";
  return {execution,direction,executionColor,directionColor,directionGlyph,exitText,pnlRole,pnlTitle};
}

function mkTapeRow(p,allOrders=[]){
  const isC=p.side==="call";
  const col=isC?"#34d399":"#f87171";
  const isW=p.prem>=500000;
  const isWS=p.source==="ws";
  const premCol=isW?"#fbbf24":p.prem>=200000?"#fb923c":"#7a8ba8";
  const d=document.createElement("div");
  d.className="trow"+(isW?" wh":"")+(p.isNew?" flash":"");
  d.style.borderLeft=isW?"2px solid var(--amber)":(isWS?"2px solid #a78bfa":"2px solid transparent");
  const prints=Math.max(1,Number(p.printCount||1));
  const type=p.orderType || (prints>1?"GROUPED":"PRINT");
  const typeCol=type.includes("SPLIT")?"#34d399":type.includes("SWEEP")?"#fbbf24":type.includes("CLUSTER")?"#22d3ee":"#7a8ba8";
  const typeText=type.includes("SPLIT")&&Number(p.venueCount)>1?`${type} ${p.venueCount}X`:type;
  const venueNote=Number(p.venueCount)>1?` across ${p.venueCount} exchanges`:"";
  d.title = p.priceMin!=null && p.priceMax!=null && p.priceMin!==p.priceMax
    ? `Fill range $${p.priceMin.toFixed(2)}–$${p.priceMax.toFixed(2)} · ${prints} original prints${venueNote}`
    : `${prints} original print${prints===1?"":"s"}${venueNote}`;
  const live=tapeEstimatedPnL(p);
  const pnlColor=live.pnl==null?"#7a8ba8":live.pnl>0?"#34d399":live.pnl<0?"#f87171":"#fbbf24";
  const pnlText=live.pnl==null?"—":`${live.pnl>=0?"+":""}${fD(live.pnl)} · ${live.pct>=0?"+":""}${(live.pct*100).toFixed(1)}%`;
  const markText=live.mark==null?"—":`$${live.mark.toFixed(2)}${live.stale?"*":""}`;
  const status=p._status||classifyTapeStatus(p,allOrders);
  const inst=institutionalScore(p,allOrders,live);
  const exec=tapeExecutionDetails(p,live);
  d.innerHTML=`
    <span class="mono" style="color:#9fb4c8;font-size:9px">${fT(p.ts)}</span>
    <span title="${exec.direction} pressure" style="color:${exec.directionColor};font-size:12px;font-weight:900">${exec.directionGlyph}</span>
    <span style="color:${col};font-size:8px;font-weight:700;padding:1px 4px;background:${col}18;border-radius:3px">${isC?"CALL":"PUT"}${isWS?'<span style="color:#a78bfa;margin-left:2px">⚡</span>':''}</span>
    <span style="color:#d8e6f5;font-weight:600">$${p.strike}</span>
    <span style="color:#7a8ba8">$${Number(p.price||0).toFixed(2)}</span>
    <span style="color:${p.size>=100?"#d8e6f5":"#7a8ba8"};font-weight:${p.size>=100?700:400}">${fN(p.size)}</span>
    <span style="color:${premCol};font-weight:${isW?700:400}">${fD(p.prem)}</span>
    <span style="color:${prints>1?"#d8e6f5":"#7f96ab"};font-weight:${prints>1?700:400}">${prints}</span>
    <span style="color:${typeCol};font-size:8px;font-weight:700">${typeText}</span>
    <span style="color:${p.delta==null?"#7f96ab":Math.abs(p.delta)>.5?"#d8e6f5":"#afc2d3"};font-size:9px">${p.delta!=null?p.delta.toFixed(2):"—"}</span>
    <span title="Execution classification from the trade price versus live NBBO" style="color:${exec.executionColor};font-size:8px;font-weight:900">${exec.execution}</span>
    <span title="Directional meaning of ${exec.execution} ${isC?"call":"put"}" style="color:${exec.directionColor};font-size:8px;font-weight:900">${exec.direction}</span>
    <span style="color:${live.stale&&live.mark!=null?"#fbbf24":"#d8e6f5"};font-size:9px;font-weight:700">${markText}</span>
    <span title="Executable price used for estimated ${exec.pnlRole} P&L" style="color:${live.stale&&live.exitPrice!=null?"#fbbf24":"#d8e6f5"};font-size:8px;font-weight:800">${exec.exitText}</span>
    <span title="${exec.pnlTitle}" style="color:${pnlColor};font-size:9px;font-weight:800">${pnlText}</span>
    ${institutionalScoreHtml(inst)}
    <span style="color:${status.color};font-size:8px;font-weight:800">${status.label}</span>`;
  return d;
}

function tapeEstimatedPnL(p){
  const live=pressureLiveMark(p);
  if(live.exitPrice==null) return {...live,pnl:null,pct:null};
  let pnl=null;
  if(p.execution==="ASK BUY") pnl=(live.exitPrice-Number(p.price||0))*Number(p.size||0)*100;
  else if(p.execution==="BID SELL") pnl=(Number(p.price||0)-live.exitPrice)*Number(p.size||0)*100;
  if(pnl==null) return {...live,pnl:null,pct:null};
  const basis=Math.max(0.01,Number(p.price||0)*Number(p.size||0)*100);
  return {...live,pnl,pct:pnl/basis};
}

function tapeTsMs(ts){
  const n=Number(ts||0);
  if(!Number.isFinite(n)) return 0;
  if(n>1e17) return n/1e6;
  if(n>1e14) return n/1e3;
  if(n>1e12) return n;
  if(n>1e10) return n;
  return n*1000;
}

function reconstructTape(raw){
  const sorted=[...raw].sort((a,b)=>tapeTsMs(a.ts)-tapeTsMs(b.ts));
  // Consolidated feeds report one routed order as several prints from different
  // exchanges. Merge those near-simultaneous pieces before sweep clustering so
  // contracts and premium represent the parent order instead of each venue leg.
  const splitOrders=[];
  for(const p of sorted){
    const t=tapeTsMs(p.ts),venue=p.exchange??p.venue??null;
    const tolerance=Math.max(0.02,Number(p.price||0)*0.005);
    let parent=null;
    for(let i=splitOrders.length-1;i>=0;i--){
      const candidate=splitOrders[i];
      if(t-candidate.lastMs>TAPE_SPLIT_PRINT_WINDOW_MS)break;
      if(candidate.sym===p.sym&&candidate.side===p.side&&candidate.execution===p.execution&&
         Number(candidate.strike)===Number(p.strike)&&
         Math.abs(Number(candidate.lastPrice)-Number(p.price))<=tolerance){parent=candidate;break;}
    }
    if(parent){
      parent.ts=Math.max(Number(parent.ts)||0,Number(p.ts)||0);parent.lastMs=t;parent.lastPrice=Number(p.price||0);
      parent.size+=Number(p.size||0);parent.prem+=Number(p.prem||0);parent.printCount++;
      parent.weightedPriceTotal+=Number(p.price||0)*Number(p.size||0);parent.price=parent.size?parent.weightedPriceTotal/parent.size:Number(p.price||0);
      parent.priceMin=Math.min(parent.priceMin,Number(p.price||0));parent.priceMax=Math.max(parent.priceMax,Number(p.price||0));
      parent.isNew=parent.isNew||p.isNew;if(p.delta!=null)parent.delta=p.delta;
      if(venue!=null&&!parent.exchangeIds.includes(String(venue)))parent.exchangeIds.push(String(venue));
      continue;
    }
    splitOrders.push({...p,firstMs:t,lastMs:t,lastPrice:Number(p.price||0),printCount:1,
      exchangeIds:venue==null?[]:[String(venue)],weightedPriceTotal:Number(p.price||0)*Number(p.size||0),
      priceMin:Number(p.price||0),priceMax:Number(p.price||0)});
  }

  const sweeps=[];
  for(const p of splitOrders){
    const t=tapeTsMs(p.ts);
    const tolerance=Math.max(0.03,Number(p.price||0)*0.015);
    let last=null;
    for(let i=sweeps.length-1;i>=0;i--){
      const candidate=sweeps[i];
      if(t-candidate.lastMs>TAPE_SWEEP_WINDOW_MS) break;
      if(candidate.sym===p.sym && candidate.side===p.side && candidate.execution===p.execution &&
         Number(candidate.strike)===Number(p.strike) &&
         Math.abs(Number(candidate.lastPrice)-Number(p.price))<=tolerance){last=candidate;break;}
    }
    if(last){
      last.ts=Math.max(Number(last.ts)||0,Number(p.ts)||0);
      last.lastMs=t;
      last.lastPrice=Number(p.price||0);
      last.size+=Number(p.size||0);
      last.prem+=Number(p.prem||0);
      last.printCount+=Number(p.printCount||1);
      last.weightedPriceTotal+=Number(p.price||0)*Number(p.size||0);
      last.price=last.size?last.weightedPriceTotal/last.size:Number(p.price||0);
      last.priceMin=Math.min(last.priceMin,Number(p.price||0));
      last.priceMax=Math.max(last.priceMax,Number(p.price||0));
      last.isNew=last.isNew||p.isNew;
      last.source=last.source||p.source;
      last.hasSplitPrints=last.hasSplitPrints||Number(p.printCount||1)>1;
      for(const venue of p.exchangeIds||[])if(!last.exchangeIds.includes(venue))last.exchangeIds.push(venue);
      if(last.execution!==p.execution) last.execution="UNCLEAR";
      if(p.delta!=null) last.delta=p.delta;
      continue;
    }
    sweeps.push({...p,lastMs:t,lastPrice:Number(p.price||0),hasSplitPrints:Number(p.printCount||1)>1,
      exchangeIds:[...(p.exchangeIds||[])]});
  }

  const clusters=[];
  for(const p of sweeps){
    const t=tapeTsMs(p.ts);
    let last=null;
    for(let i=clusters.length-1;i>=0;i--){
      const candidate=clusters[i];
      if(t-candidate.lastMs>TAPE_CLUSTER_WINDOW_MS) break;
      if(candidate.sym===p.sym && candidate.side===p.side && candidate.execution===p.execution &&
         Number(candidate.strike)===Number(p.strike)){last=candidate;break;}
    }
    if(last){
      last.ts=Math.max(Number(last.ts)||0,Number(p.ts)||0);
      last.lastMs=t;
      last.size+=Number(p.size||0);
      last.prem+=Number(p.prem||0);
      last.printCount+=Number(p.printCount||1);
      last.groupCount++;
      last.weightedPriceTotal+=Number(p.price||0)*Number(p.size||0);
      last.price=last.size?last.weightedPriceTotal/last.size:Number(p.price||0);
      last.priceMin=Math.min(last.priceMin,Number(p.priceMin??p.price)||0);
      last.priceMax=Math.max(last.priceMax,Number(p.priceMax??p.price)||0);
      last.isNew=last.isNew||p.isNew;
      last.hasSplitPrints=last.hasSplitPrints||p.hasSplitPrints;
      for(const venue of p.exchangeIds||[])if(!last.exchangeIds.includes(venue))last.exchangeIds.push(venue);
      if(last.execution!==p.execution) last.execution="UNCLEAR";
      if(p.delta!=null) last.delta=p.delta;
    }else{
      clusters.push({...p,lastMs:t,groupCount:1,exchangeIds:[...(p.exchangeIds||[])]});
    }
  }
  return clusters.map(p=>({...p,venueCount:p.exchangeIds.length,
    orderType:p.hasSplitPrints?"SPLIT":p.groupCount>1?"CLUSTER":p.printCount>1?"SWEEP":"BLOCK"})).sort((a,b)=>tapeTsMs(b.ts)-tapeTsMs(a.ts));
}

function etTodayYmd(){
  const parts=Object.fromEntries(new Intl.DateTimeFormat("en-US",{
    timeZone:"America/New_York",year:"numeric",month:"2-digit",day:"2-digit"
  }).formatToParts(new Date()).filter(p=>p.type!=="literal").map(p=>[p.type,p.value]));
  return `${parts.year}-${parts.month}-${parts.day}`;
}

function nextWeekday(n=0){
  const [year,month,day]=etTodayYmd().split("-").map(Number);
  const d=new Date(Date.UTC(year,month-1,day+n));
  while(d.getUTCDay()===0||d.getUTCDay()===6) d.setUTCDate(d.getUTCDate()+1);
  return d.toISOString().slice(0,10);
}

function isValidExpiry(value){
  if(!/^\d{4}-\d{2}-\d{2}$/.test(String(value||""))) return false;
  const d=new Date(`${value}T00:00:00Z`);
  return Number.isFinite(d.getTime()) && d.getUTCDay()!==0 && d.getUTCDay()!==6;
}

function getSelectedExpiry(){
  const input=document.getElementById("expiry-select");
  const selected=String(input?.value||localStorage.getItem("spyflow_selected_expiry")||"");
  return isValidExpiry(selected) ? selected : nextWeekday(0);
}

function expiryDteLabel(value){
  const today=new Date(`${etTodayYmd()}T00:00:00Z`);
  const expiry=new Date(`${value}T00:00:00Z`);
  const days=Math.max(0,Math.round((expiry-today)/86400000));
  return days===0 ? "0DTE · today" : `${days}DTE · selected expiration`;
}

function updateExpiryNote(value){
  const note=document.getElementById("expiry-note");
  if(note) note.textContent=expiryDteLabel(value);
}

function initExpirySelector(){
  const input=document.getElementById("expiry-select");
  if(!input) return;
  const minimum=nextWeekday(0);
  let selected=localStorage.getItem("spyflow_selected_expiry")||minimum;
  if(!isValidExpiry(selected)||selected<minimum) selected=minimum;
  input.min=minimum;
  input.value=selected;
  localStorage.setItem("spyflow_selected_expiry",selected);
  updateExpiryNote(selected);
}

function changeExpiration(value){
  const input=document.getElementById("expiry-select");
  if(!isValidExpiry(value)){
    const fallback=getSelectedExpiry();
    if(input) input.value=fallback;
    showErr("Select a weekday expiration date.");
    return;
  }
  const previous=String(localStorage.getItem("spyflow_selected_expiry")||nextWeekday(0));
  if(value===previous && chain.length) return;

  if(pressurePersistTimer){
    clearTimeout(pressurePersistTimer);
    pressurePersistTimer=null;
  }
  mergeChartFlowOrders(currentQualifyingChartFlowOrders());
  persistPressurePrints(previous);
  persistTape(previous);
  localStorage.setItem("spyflow_selected_expiry",value);
  if(input) input.value=value;
  updateExpiryNote(value);

  chainRequestId++;
  unsubscribeAllMassiveContracts();
  optionQuoteMap.clear();
  chain=[];
  tapePrints=[];
  loadTape();
  pressurePrints=[];
  pressurePrintIds.clear();
  seenOptionTradeKeys.clear();
  seenOptionTradeQueue=[];
  prevSnaps={};
  isFirstLoad=true;
  loadPressurePrints();
  document.getElementById("ct-v").textContent="—";
  document.getElementById("ct-s").textContent="";
  setStatus(`loading ${value} expiration…`);
  renderFlowTape();
  renderPressureTape(true);
  scheduleChartFlowArchive();
  scheduleFlowCandleLabels();
  refreshFlowVolumeSeries();
  fetchAll();
}

function pressureStoreKey(expiry=getSelectedExpiry()){
  return `${PRESSURE_STORE_KEY_PREFIX}:${expiry}`;
}

// clock
function updateMarketClock(){
  const el=document.getElementById("clk");
  if(el) el.textContent=`${formatMarketTime(new Date())} ${marketZoneName(new Date())}`;
}
updateMarketClock();
setInterval(updateMarketClock,1000);

// ─── simulation engine ────────────────────────────────────────────────────────
let SIM_MODE   = false;
let simPrice0  = 562.45;   // starting price
let simPrice   = 562.45;   // current sim price
let simIv      = 0.18;
let simTick    = 0;        // ticks elapsed
let simElapsed = 0;        // seconds elapsed
let simScenario= "bull";   // bull | bear | chop | spike
let simSpeed   = 1;        // 1 | 2 | 5
let simSpeedTimer = null;
let simOIMap   = {};       // stable OI per strike_type
let simVolMap  = {};       // accumulated volume per strike_type

// Black-Scholes helpers
function _erf(x){
  const t=1/(1+0.3275911*Math.abs(x));
  const y=1-(((((1.061405429*t-1.453152027)*t)+1.421413741)*t-0.284496736)*t+0.254829592)*t*Math.exp(-x*x);
  return x>=0?y:-y;
}
function _N(x){return 0.5*(1+_erf(x/Math.SQRT2));}
function bsPrice(S,K,T,sigma,isCall){
  if(T<=1e-6) return Math.max(0,isCall?S-K:K-S);
  const d1=(Math.log(S/K)+(0.5*sigma*sigma)*T)/(sigma*Math.sqrt(T));
  const d2=d1-sigma*Math.sqrt(T);
  if(isCall) return Math.max(0.01,S*_N(d1)-K*_N(d2));
  return Math.max(0.01,K*_N(-d2)-S*_N(-d1));
}
function bsDelta(S,K,T,sigma,isCall){
  if(T<=1e-6) return isCall?(S>K?1:0):(S<K?-1:0);
  const d1=(Math.log(S/K)+(0.5*sigma*sigma)*T)/(sigma*Math.sqrt(T));
  return isCall?_N(d1):_N(d1)-1;
}
function bsGamma(S,K,T,sigma){
  if(T<=1e-6) return 0;
  const d1=(Math.log(S/K)+(0.5*sigma*sigma)*T)/(sigma*Math.sqrt(T));
  return Math.exp(-d1*d1/2)/(S*sigma*Math.sqrt(T)*Math.sqrt(2*Math.PI));
}
function bsTheta(S,K,T,sigma,isCall){
  if(T<=1e-6) return 0;
  const d1=(Math.log(S/K)+(0.5*sigma*sigma)*T)/(sigma*Math.sqrt(T));
  const d2=d1-sigma*Math.sqrt(T);
  const nd1=Math.exp(-d1*d1/2)/Math.sqrt(2*Math.PI);
  const base=-(S*nd1*sigma)/(2*Math.sqrt(T));
  return isCall?base/365:base/365;
}
function bsVega(S,K,T,sigma){
  if(T<=1e-6) return 0;
  const d1=(Math.log(S/K)+(0.5*sigma*sigma)*T)/(sigma*Math.sqrt(T));
  const nd1=Math.exp(-d1*d1/2)/Math.sqrt(2*Math.PI);
  return S*nd1*Math.sqrt(T)*0.01;  // $ per 1% IV change
}

// Init stable OI when sim launches
function initSimOI(base){
  simOIMap={};simVolMap={};
  for(let s=base-25;s<=base+25;s+=0.5){
    ["call","put"].forEach(type=>{
      const isC=type==="call",dist=Math.abs(s-base);
      const oiBase=Math.max(500,Math.round(15000*Math.exp(-dist*.12)*(0.7+Math.random()*.6)));
      simOIMap[`${s}_${type}`]=oiBase;
      simVolMap[`${s}_${type}`]=Math.round(oiBase*(0.1+Math.random()*.15));
    });
  }
}

// Generate full chain snapshot at current sim state
function simChain(){
  const S=simPrice, T=simTimeToExpiry();
  const sigma0=simIv;
  const priceMove=(S-simPrice0)/simPrice0;
  // skew: IV rises for OTM puts on down moves
  const skewFactor=Math.max(0,-(priceMove)*8);

  const result=[];
  for(let s=S-25;s<=S+25;s+=0.5){
    s=Math.round(s*2)/2;
    ["call","put"].forEach(type=>{
      const isC=type==="call",dist=Math.abs(s-S);
      // IV smile + skew
      const itmDist=(s-S)/S;
      const smile=0.015+dist*0.0012;
      const skew=(!isC&&s<S)?skewFactor*0.008:0;
      const iv=Math.min(2.0,Math.max(0.08,sigma0+smile+skew));
      const lp=bsPrice(S,s,T,iv,isC);
      const delta=bsDelta(S,s,T,iv,isC);
      const gamma=bsGamma(S,s,T,iv);
      const theta=bsTheta(S,s,T,iv,isC);
      const vega=bsVega(S,s,T,iv);
      const key=`${s}_${type}`;
      if(!simOIMap[key]){simOIMap[key]=Math.max(200,Math.round(5000*Math.exp(-dist*.15)));simVolMap[key]=0;}
      result.push({
        details:{strike_price:s,contract_type:type},
        day:{volume:simVolMap[key]},
        open_interest:simOIMap[key],
        implied_volatility:iv,
        greeks:{delta:+delta.toFixed(3),gamma:+gamma.toFixed(5),theta:+theta.toFixed(4),vega:+vega.toFixed(4)},
        last_trade:{price:+lp.toFixed(2),size:Math.round(Math.random()*20+1),sip_timestamp:Date.now()*1e6},
        last_quote:(()=>{
          // Simulated NBBO with strike-distance dependent spread + size depth
          const spread = Math.max(0.01, lp*0.01 + dist*0.002);
          const ask = +(lp + spread/2).toFixed(2);
          const bid = +Math.max(0.01, lp - spread/2).toFixed(2);
          // Larger sizes nearer the money + occasional iceberg-like blocks
          const baseSz = Math.max(1, Math.round(80*Math.exp(-dist*0.2) + Math.random()*40));
          const askSz = baseSz + (Math.random()<0.08 ? Math.round(Math.random()*400) : 0);
          const bidSz = baseSz + (Math.random()<0.08 ? Math.round(Math.random()*400) : 0);
          return {midpoint:+lp.toFixed(2), ask, bid, ask_size:askSz, bid_size:bidSz};
        })()
      });
    });
  }
  return result;
}

// Seconds until 4pm
function simTimeToExpiry(){
  const now=new Date();
  const close=new Date(); close.setHours(16,0,0,0);
  const realRemaining=Math.max(30,(close-now)/1000);
  // compress: each real second = simSpeed * 3 sim seconds
  const compressed=realRemaining/(1+(simElapsed/realRemaining)*0.5);
  return Math.max(1/365/24,compressed/(365*24*3600));
}

// Scenario drift + vol params
function simParams(){
  switch(simScenario){
    case "bull":  return{drift:+0.00035,vol:0.008,ivDrift:-0.0003,flowBias:0.6};
    case "bear":  return{drift:-0.00035,vol:0.009,ivDrift:+0.0006,flowBias:-0.6};
    case "chop":  return{drift:0,       vol:0.006,ivDrift:0,      flowBias:0};
    case "spike": return{drift:0,       vol:0.025,ivDrift:+0.0012,flowBias:0};
    default:      return{drift:0,       vol:0.008,ivDrift:0,      flowBias:0};
  }
}

// One simulation tick — called by fetchAll when SIM_MODE
function simStep(){
  simTick++;
  simElapsed+=12*simSpeed;
  const {drift,vol,ivDrift,flowBias}=simParams();

  // GBM price step
  const z=(Math.random()+Math.random()+Math.random()-1.5)*0.8165; // approx normal
  const dt=3/3600; // 3s as fraction of hour
  const dP=simPrice*(drift+vol*Math.sqrt(dt)*z);
  simPrice=Math.max(400,+(simPrice+dP).toFixed(2));

  // Generic simulated option IV, independent of any external volatility index.
  const ivNoise=(Math.random()+Math.random()-1)*0.5;
  const dIv=-dP/simPrice*simIv*8+ivDrift*dt*10+ivNoise*0.0015;
  simIv=Math.max(0.10,Math.min(0.80,simIv+dIv));

  // Volume accumulation — bias toward scenario direction
  const bias=flowBias+(dP>0?0.3:-0.3); // momentum
  const S=simPrice;
  for(const key of Object.keys(simOIMap)){
    const [strikeStr,type]=key.split("_");
    const strike=+strikeStr,isC=type==="call";
    const dist=Math.abs(strike-S);
    const atm=Math.exp(-dist*.18);
    // directional flow: bull→calls, bear→puts
    const dirBias=isC?Math.max(0,bias):Math.max(0,-bias);
    const baseFlow=Math.round(atm*(150+Math.random()*200)*dirBias+atm*(30+Math.random()*60));
    simVolMap[key]=(simVolMap[key]||0)+Math.max(0,baseFlow);
  }

  // Inject tape prints for this tick
  const numPrints=Math.round(3+Math.random()*8+Math.abs(dP/simPrice)*500);
  for(let i=0;i<numPrints;i++){
    const isC=Math.random()<0.5+flowBias*0.25+(dP>0?0.15:-0.15);
    const dist=(Math.random()<0.6?1:Math.ceil(Math.random()*8))*0.5;
    const strike=Math.round((isC?S+dist:S-dist)*2)/2;
    const T=simTimeToExpiry();
    const iv=simIv+0.015+dist*0.001;
    const price=Math.max(0.01,bsPrice(S,strike,T,iv,isC));
    const size=Math.round(Math.exp(Math.random()*4.5)+1);
    const prem=price*size*100;
    tapePrints.unshift({
      ts:(Date.now()-Math.random()*11000)*1e6,
      side:isC?"call":"put",strike,price:+price.toFixed(2),size,prem,
      iv:+iv.toFixed(3),
      delta:+bsDelta(S,strike,T,iv,isC).toFixed(2),
      isNew:true
    });
  }
  tapePrints=tapePrints.sort((a,b)=>b.ts-a.ts).slice(0,TAPE_RAW_MAX);

  // Rebuild chain
  chain=simChain();
  spyPrice=simPrice;

  // Update UI price displays
  const pEl=document.getElementById("spy-v"); pEl.textContent=simPrice.toFixed(2);
  const move=simPrice-simPrice0,movePct=(move/simPrice0*100);
  const mCol=move>=0?"var(--green)":"var(--red)";
  pEl.style.color=mCol;
  const cEl=document.getElementById("spy-c");
  cEl.textContent=`${move>=0?"▲":"▼"} ${Math.abs(movePct).toFixed(2)}%`;
  cEl.style.color=mCol;

  // Sim move badge
  const smEl=document.getElementById("sim-move");
  smEl.textContent=`${move>=0?"▲":"▼"} ${Math.abs(move).toFixed(2)} (${Math.abs(movePct).toFixed(2)}%)`;
  smEl.style.color=mCol;
  document.getElementById("sim-elapsed").textContent=`t+${Math.floor(simElapsed/60)}m${simElapsed%60<10?"0":""}${Math.floor(simElapsed%60)}s`;

  diffAndAccumulate(chain);
  renderAll();
  setStatus(`SIM · tick ${simTick} · ${chain.length} contracts · ${simScenario.toUpperCase()}`);
}

function setScenario(s){
  simScenario=s;
  ["bull","bear","chop","spike"].forEach(x=>{
    const btn=document.getElementById("sc-"+x);
    if(!btn)return;
    const cols={bull:"#34d399",bear:"#f87171",chop:"#fbbf24",spike:"#a78bfa"};
    if(x===s){btn.style.borderColor=cols[s];btn.style.background=cols[s]+"22";btn.style.color=cols[s];btn.classList.add("on");}
    else{btn.style.borderColor="";btn.style.background="";btn.style.color="";btn.classList.remove("on");}
  });
}
function setSimSpeed(v){
  simSpeed=v;
  [1,2,5].forEach(x=>{
    const b=document.getElementById("sp-"+x);if(!b)return;
    if(x===v){b.classList.add("on");b.style.borderColor="var(--accent)";b.style.background="rgba(56,189,248,.12)";b.style.color="var(--accent)";}
    else{b.classList.remove("on");b.style.borderColor="";b.style.background="";b.style.color="";}
  });
  // restart timer at new speed
  if(SIM_MODE){
    clearInterval(arTimer);
    arTimer=setInterval(fetchAll,Math.max(1000,Math.round(3000/simSpeed)));
  }
}

function launchSim(){
  SIM_MODE=true; DEMO_MODE=false; API_KEY="";
  simPrice0=562.45; simPrice=562.45; simIv=0.18;
  simTick=0; simElapsed=0; simScenario="bull"; simSpeed=1;
  tapePrints=[];pressurePrints=[];pressurePrintIds.clear();optionQuoteMap.clear();seenOptionTradeKeys.clear();seenOptionTradeQueue=[];prevSnaps={};isFirstLoad=false;
  initSimOI(simPrice0);
  chain=simChain();
  spyPrice=simPrice;

  document.getElementById("spy-v").textContent=simPrice0.toFixed(2);
  document.getElementById("spy-v").style.color="var(--bright)";
  document.getElementById("spy-c").textContent="▲ 0.00%";
  document.getElementById("spy-c").style.color="var(--dim)";
  document.getElementById("mode-badge").className="badge";
  document.getElementById("mode-badge").style.cssText="background:rgba(167,139,250,.14);color:#a78bfa;border:1px solid rgba(167,139,250,.3)";
  document.getElementById("mode-badge").textContent="◈ SIM";
  const simExpiry=getSelectedExpiry();
  const expiryInput=document.getElementById("expiry-select");
  if(expiryInput) expiryInput.value=simExpiry;
  updateExpiryNote(simExpiry);
  document.getElementById("ct-v").textContent=chain.length;
  document.getElementById("ct-s").textContent=`C ${chain.filter(c=>c.details.contract_type==="call").length} · P ${chain.filter(c=>c.details.contract_type==="put").length}`;
  document.getElementById("sim-bar").style.display="flex";
  document.getElementById("spy-chart-lbl").textContent="SPY INTRADAY (SIMULATION)";
  setScenario("bull"); setSimSpeed(1);
  hideGate();
  renderAll();
  setStatus("SIM · ready · tick 0");
  clearInterval(arTimer);
  arTimer=setInterval(fetchAll,3000);
}

function stopSim(){
  SIM_MODE=false; DEMO_MODE=false;
  clearInterval(arTimer);
  document.getElementById("sim-bar").style.display="none";
  document.getElementById("mode-badge").className="badge bw";
  document.getElementById("mode-badge").style.cssText="";
  document.getElementById("mode-badge").textContent="NO KEY";
  showGate();
}



// ─── Massive.com / Polygon API (api.massive.com is the new base; polygon.io still works) ─
function optionsApiKey(){
  return MASSIVE_KEY || API_KEY;
}

// Chỉ thay thế hàm pg, GIỮ NGUYÊN TOÀN BỘ CÁC BIẾN PHÍA TRÊN
async function pg(path) {
    let localUrl = '';
    
    if (path.includes('/snapshot/locale/us/markets/stocks/tickers/SPY')) {
        localUrl = '/scanner/spy-snapshot';
    } else if (path.includes('/aggs/ticker/SPY/prev')) {
        localUrl = '/scanner/spy-prev';
    } else if (path.includes('/snapshot/options/SPY')) {
        const params = new URLSearchParams(path.split('?')[1]);
        localUrl = `/scanner/spy-chain?expiration_date=${params.get('expiration_date')}`;
    } else if (path.includes('/aggs/ticker/SPY/range/1/minute/')) {
        const parts = path.split('?')[0].split('/');
        const start = parts[parts.length - 2];
        const end = parts[parts.length - 1];
        localUrl = `/scanner/spy-candles?start=${start}&end=${end}`;
    } else {
        return {}; // Bỏ qua nếu không đúng route
    }

    const r = await fetch(localUrl, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': window.AppConfig.csrfToken,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    });
    
    if(!r.ok) throw new Error(`${r.status} Proxy Error`);
    return r.json();
}

let isFetching = false;

async function fetchAll() {
  if (SIM_MODE) { simStep(); return; }
  
  // CHỐT CHẶN: Đang tải data thì từ chối gọi thêm để tránh kẹt server
  if (isFetching) return; 
  isFetching = true;
  
  const requestId = ++chainRequestId;
  const expiry = getSelectedExpiry();
  updateExpiryNote(expiry);
  
  const spin = document.getElementById("spin");
  if(spin) spin.style.display = "inline";
  
  document.getElementById("errbox").style.display = "none";
  document.getElementById("plan-box").style.display = "none";
  setStatus("fetching…");

  let spySource = "";
  try {
    const sj = await pg("/v2/snapshot/locale/us/markets/stocks/tickers/SPY");
    const sp  = sj?.ticker?.day?.c ?? sj?.ticker?.lastTrade?.p ?? sj?.ticker?.min?.c ?? null;
    const pv  = sj?.ticker?.prevDay?.c ?? null;
    if (sp) { spyPrice = +Number(sp).toFixed(2); spySource = "massive·rest"; }
    if (pv && !spyPrevClose) spyPrevClose = +Number(pv).toFixed(2); 
    if (sp && pv) { 
        const chg = ((spyPrice-pv)/pv*100).toFixed(2); 
        const el = document.getElementById("spy-c"); 
        if(el) {
            el.textContent = `${+chg>=0?"▲":"▼"} ${Math.abs(chg)}%`; 
            el.style.color = +chg>=0?"var(--green)":"var(--red)";
        }
    }
  } catch(_) {}

  if (!spyPrice) {
    try {
      const aj = await pg("/v2/aggs/ticker/SPY/prev?adjusted=true");
      spyPrice  = aj?.results?.[0]?.c ?? null;
      spySource = "massive·eod";
    } catch(_) {}
  }

  if (spyPrice) {
    const vEl = document.getElementById("spy-v");
    if(vEl) {
        vEl.textContent = spyPrice.toFixed(2);
        vEl.style.color = "var(--bright)";
    }
    const cEl = document.getElementById("spy-c");
    if(cEl) cEl.style.fontSize = "9px";
  }

  try {
    // Gọi Laravel lấy toàn bộ chain đã được gộp trang sẵn
    const cj = await pg(`/v3/snapshot/options/SPY?expiration_date=${expiry}&limit=250`);
    chain = cj?.results ?? [];

    if (requestId !== chainRequestId || expiry !== getSelectedExpiry()) { 
        isFetching = false; return; 
    }
    if (!chain.length) throw Object.assign(new Error(`No SPY option contracts found for ${expiry}.`),{status:404});

    diffAndAccumulate(chain);
    
    const uPrice = chain.find(c => c?.underlying_asset?.price > 0)?.underlying_asset?.price;
    if(uPrice) applySpyPrice(+Number(uPrice).toFixed(2), "options");
    
    const mb = document.getElementById("mode-badge");
    if(mb) { mb.className="badge bl"; mb.textContent="⚡ LIVE"; }
    
    const ctV = document.getElementById("ct-v");
    if(ctV) ctV.textContent = chain.length;
    
    const ctS = document.getElementById("ct-s");
    if(ctS) ctS.textContent = `C ${chain.filter(c=>c.details?.contract_type==="call").length} · P ${chain.filter(c=>c.details?.contract_type==="put").length}`;
    
    setStatus(`${chain.length} contracts · ${expiry}`);
  } catch(e) {
    if (requestId !== chainRequestId) { isFetching = false; return; }
    chain = [];
    showErr(e.message);
    setStatus(e.message || "error");
  }

  if (requestId === chainRequestId) {
    renderAll();
    if(spin) spin.style.display = "none";
  }
  
  // Mở chốt chặn cho lần tải tiếp theo
  isFetching = false;
}

// ─── derive & render ──────────────────────────────────────────────────────────

function updatePremiumWallDisplays(calls=chain.filter(c=>c.details?.contract_type==="call"), puts=chain.filter(c=>c.details?.contract_type==="put")){
  const sessionCutoff=new Date(); sessionCutoff.setHours(0,0,0,0);
  const cutoffMs=sessionCutoff.getTime(), selectedExpiry=getSelectedExpiry();
  const liveBySide={call:new Map(),put:new Map()}, pressureBySide={call:new Map(),put:new Map()};
  for(const p of tapePrints){
    if(!p||!Number.isFinite(+p.prem)||tapeTsMs(p.ts)<cutoffMs) continue;
    const parsed=p.sym?parseOCC(p.sym):null;
    if(parsed?.expiration&&selectedExpiry&&parsed.expiration!==selectedExpiry) continue;
    if(p.side!=="call"&&p.side!=="put") continue;
    const strike=Number(p.strike), premium=Number(p.prem||0);
    if(!Number.isFinite(strike)||premium<=0) continue;
    if(p.execution==="ASK BUY"){
      liveBySide[p.side].set(strike,(liveBySide[p.side].get(strike)||0)+premium);
      pressureBySide[p.side].set(strike,(pressureBySide[p.side].get(strike)||0)+premium);
    }else if(p.execution==="BID SELL"){
      pressureBySide[p.side].set(strike,(pressureBySide[p.side].get(strike)||0)-premium);
    }
  }
  const maxEntry=m=>{let b=null;for(const [strike,premium] of m)if(!b||premium>b.premium)b={strike,premium};return b;};
  const maxAbsEntry=m=>{let b=null;for(const [strike,net] of m)if(!b||Math.abs(net)>Math.abs(b.net))b={strike,net};return b;};
  const callLive=maxEntry(liveBySide.call),putLive=maxEntry(liveBySide.put);
  const callPressure=maxAbsEntry(pressureBySide.call),putPressure=maxAbsEntry(pressureBySide.put);
  const S2=spyPrice?spyPrice*spyPrice/100:1,gexBySide={call:new Map(),put:new Map()};
  for(const c of calls){const strike=Number(c.details?.strike_price);if(!Number.isFinite(strike))continue;const g=(c.greeks?.gamma??0)*(c.open_interest??0)*100*S2;gexBySide.call.set(strike,(gexBySide.call.get(strike)||0)+g);}
  for(const c of puts){const strike=Number(c.details?.strike_price);if(!Number.isFinite(strike))continue;const g=(c.greeks?.gamma??0)*(c.open_interest??0)*100*S2;gexBySide.put.set(strike,(gexBySide.put.get(strike)||0)+g);}
  const callGex=maxEntry(gexBySide.call),putGex=maxEntry(gexBySide.put);
  const fmtGex=v=>{const a=Math.abs(v||0);if(a>=1e9)return `$${(a/1e9).toFixed(2)}B`;if(a>=1e6)return `$${(a/1e6).toFixed(0)}M`;if(a>=1e3)return `$${(a/1e3).toFixed(0)}K`;return `$${a.toFixed(0)}`;};
  const fmtSigned=v=>`${v>=0?"+":"-"}${fD(Math.abs(v||0))}`,set=(id,text)=>{const e=document.getElementById(id);if(e)e.textContent=text;};
  set("cw-live",callLive?`$${callLive.strike} · ${fD(callLive.premium)}`:"—"); set("pw-live",putLive?`$${putLive.strike} · ${fD(putLive.premium)}`:"—");
  set("cw-live-sub",callLive?"today's aggressive call ask-buy premium":"waiting for aggressive call buys"); set("pw-live-sub",putLive?"today's aggressive put ask-buy premium":"waiting for aggressive put buys");
  set("cw-gex",callGex?`$${callGex.strike} · ${fmtGex(callGex.premium)}`:"—"); set("pw-gex",putGex?`$${putGex.strike} · ${fmtGex(putGex.premium)}`:"—");
  set("cw-pressure",callPressure?`$${callPressure.strike} · ${fmtSigned(callPressure.net)}`:"—"); set("pw-pressure",putPressure?`$${putPressure.strike} · ${fmtSigned(putPressure.net)}`:"—");
  set("cw-pressure-sub",callPressure?(callPressure.net>=0?"net aggressive call buying":"net aggressive call selling"):"waiting for classified prints");
  set("pw-pressure-sub",putPressure?(putPressure.net>=0?"net aggressive put buying":"net aggressive put selling"):"waiting for classified prints");
  liveWallLevels={callPremium:callLive?.strike??null,putPremium:putLive?.strike??null,callPressure:callPressure?.strike??null,putPressure:putPressure?.strike??null,callGex:callGex?.strike??null,putGex:putGex?.strike??null};
  refreshChartLevels();
}

function renderAll(){
  if(!chain.length) return;
  const calls=chain.filter(c=>c.details?.contract_type==="call");
  const puts =chain.filter(c=>c.details?.contract_type==="put");

  const cVol  =calls.reduce((s,c)=>s+(c.day?.volume??0),0);
  const pVol  =puts.reduce((s,c)=>s+(c.day?.volume??0),0);
  const cPrem =calls.reduce((s,c)=>s+rowP(c),0);
  const pPrem =puts.reduce((s,c)=>s+rowP(c),0);
  const cOI   =calls.reduce((s,c)=>s+(c.open_interest??0),0);
  const pOI   =puts.reduce((s,c)=>s+(c.open_interest??0),0);
  const cDelta=calls.reduce((s,c)=>s+(c.greeks?.delta??0)*(c.day?.volume??0)*100,0);
  const pDelta=puts.reduce((s,c)=>s+Math.abs(c.greeks?.delta??0)*(c.day?.volume??0)*100,0);
  const cGamma=calls.reduce((s,c)=>s+(c.greeks?.gamma??0)*(c.day?.volume??0)*100,0);
  const pGamma=puts.reduce((s,c)=>s+(c.greeks?.gamma??0)*(c.day?.volume??0)*100,0);
  const netD  =cDelta-pDelta, pcR=pVol/(cVol||1);

  const vI =(cVol-pVol)/(cVol+pVol||1);
  const prI=(cPrem-pPrem)/(cPrem+pPrem||1);
  const dI =(cDelta-pDelta)/(cDelta+pDelta||1);
  const oI =(cOI-pOI)/(cOI+pOI||1);
  const pcI=(1-pcR)/(1+pcR);
  const score=vI*.25+prI*.30+dI*.25+oI*.10+pcI*.10;
  const abs=Math.abs(score);

  // signal
  let lbl,col,bg;
  if(score>.25){lbl="BULLISH";col="#34d399";bg="rgba(52,211,153,.07)";}
  else if(score>.08){lbl="SLIGHT BULL";col="#6ee7b7";bg="rgba(52,211,153,.04)";}
  else if(score<-.25){lbl="BEARISH";col="#f87171";bg="rgba(248,113,113,.07)";}
  else if(score<-.08){lbl="SLIGHT BEAR";col="#fca5a5";bg="rgba(248,113,113,.04)";}
  else{lbl="BALANCED";col="#fbbf24";bg="rgba(251,191,36,.05)";}
  document.getElementById("sig-dir").textContent=lbl; document.getElementById("sig-dir").style.color=col;
  document.getElementById("sig-sub").textContent=`Score: ${(score*100).toFixed(1)} · P/C ${pcR.toFixed(2)}`;
  document.getElementById("sig-str").textContent=`Strength: ${"█".repeat(Math.round(abs*10))}${"░".repeat(10-Math.round(abs*10))} ${(abs*100).toFixed(0)}%`;
  document.getElementById("sig-str").style.color=col;
  const sb=document.getElementById("signal-box"); sb.style.background=bg; sb.style.borderColor=col+"30";

  // imb bars
  setBar("b-vol","bv-vol",vI,`${(vI*100).toFixed(1)}%`);
  setBar("b-prem","bv-prem",prI,`${(prI*100).toFixed(1)}%`);
  setBar("b-delta","bv-delta",dI,`${(dI*100).toFixed(1)}%`);
  setBar("b-oi","bv-oi",oI,`${(oI*100).toFixed(1)}%`);
  setBar("b-pc","bv-pc",(1-pcR)/(1+pcR),pcR.toFixed(2));

  // meters
  setMeter("m-put","m-call",vI);
  setMeter("pm-put","pm-call",prI);

  // strike ladder
  const byS={};
  calls.forEach(c=>{const s=c.details?.strike_price;if(!s)return;if(!byS[s])byS[s]={s,cv:0,pv:0};byS[s].cv+=c.day?.volume??0;});
  puts.forEach(c=>{const s=c.details?.strike_price;if(!s)return;if(!byS[s])byS[s]={s,cv:0,pv:0};byS[s].pv+=c.day?.volume??0;});
  const ladder=Object.values(byS).sort((a,b)=>b.s-a.s);
  const mxV=Math.max(...ladder.map(r=>Math.max(r.cv,r.pv)),1);
  const ld=document.getElementById("strike-ladder"); ld.innerHTML="";
  ladder.filter(r=>!spyPrice||Math.abs(r.s-spyPrice)<=20).forEach(r=>{
    const isATM=spyPrice&&Math.abs(r.s-spyPrice)<1.5;
    const cw=(r.cv/mxV*48).toFixed(1), pw=(r.pv/mxV*48).toFixed(1);
    const imb=r.cv+r.pv>0?(r.cv-r.pv)/(r.cv+r.pv):0;
    const c2=imb>.2?"#34d399":imb<-.2?"#f87171":"#fbbf24";
    const div=document.createElement("div"); div.className="sk-row"+(isATM?" sk-atm":"");
    div.style.border=isATM?"1px solid rgba(56,189,248,.25)":"1px solid transparent";
    div.innerHTML=`<span class="sk-lbl" style="color:${c2}">$${r.s}</span>
      <div class="sk-track"><div class="sk-put" style="width:${pw}%"></div><div class="sk-call" style="width:${cw}%"></div><div class="sk-mid"></div></div>
      <span class="sk-vols" style="color:${c2}">C${fN(r.cv)} P${fN(r.pv)}</span>
      ${isATM?'<span class="mono" style="font-size:8px;color:var(--accent);flex-shrink:0">◄ATM</span>':''}`;
    ld.appendChild(div);
  });

  // Individual live $300K+ prints classified against live option NBBO
  renderPressureTape();

  // flow tape
  renderFlowTape();
  if(document.getElementById("tc-chart")?.classList.contains("on")) scheduleFlowCandleLabels();

  // premium tab
  document.getElementById("cp-total").textContent=fD(cPrem);
  document.getElementById("pp-total").textContent=fD(pPrem);
  document.getElementById("cp-ct").textContent=`${calls.length} call contracts`;
  document.getElementById("pp-ct").textContent=`${puts.length} put contracts`;
  document.getElementById("cp-avg").textContent=`avg ${fD(calls.length?cPrem/calls.length:0)} each`;
  document.getElementById("pp-avg").textContent=`avg ${fD(puts.length?pPrem/puts.length:0)} each`;
  const wh=chain.filter(c=>rowP(c)>=500000).sort((a,b)=>rowP(b)-rowP(a));
  document.getElementById("wh-lbl").textContent=`🐋 WHALE BLOCKS ≥$500K (${wh.length})`;
  renderRows("wh-body",wh,"No whale blocks yet — may appear during peak hours");

  // The Intelligence, Net Delta, Net GEX and Net VEX panels were removed.
  // Keep only the Premium-tab summaries and the remaining chart work on the
  // live refresh path so those hidden analytics no longer consume render time.
  {
    const callVolumeTotal=cVol||1, putVolumeTotal=pVol||1;
    const weightedCallStrike=calls.reduce((sum,c)=>sum+(c.details?.strike_price??0)*(c.day?.volume??0),0)/callVolumeTotal;
    const weightedCallPrice=calls.reduce((sum,c)=>sum+(c.last_trade?.price??0)*(c.day?.volume??0),0)/callVolumeTotal;
    const callItmVolume=calls.reduce((sum,c)=>spyPrice&&(c.details?.strike_price??0)<spyPrice?sum+(c.day?.volume??0):sum,0);
    const callItmFraction=cVol>0?callItmVolume/cVol:0;
    const callTheta=calls.reduce((sum,c)=>sum+Math.abs(c.greeks?.theta??0)*(c.day?.volume??0)*100,0);
    const largestCall=calls.reduce((best,c)=>{const premium=rowP(c);return premium>(best?.prem??0)?{strike:c.details?.strike_price,prem:premium}:best;},null);
    const callIvWeighted=calls.reduce((sum,c)=>sum+(c.implied_volatility??0)*(c.day?.volume??0),0)/callVolumeTotal;

    document.getElementById("cp-wacp").textContent=weightedCallPrice>0?`$${weightedCallPrice.toFixed(2)} avg · $${weightedCallStrike.toFixed(1)} center`:"—";
    document.getElementById("cp-itm-fill").style.width=(callItmFraction*100).toFixed(1)+"%";
    document.getElementById("cp-itm").textContent=`ITM ${(callItmFraction*100).toFixed(0)}%`;
    document.getElementById("cp-otm").textContent=`OTM ${((1-callItmFraction)*100).toFixed(0)}%`;
    document.getElementById("cp-theta").textContent=callTheta>0?fD(callTheta)+"/day":"—";
    document.getElementById("cp-largest").textContent=largestCall?.prem>0?`${fD(largestCall.prem)} @ $${largestCall.strike}`:"—";
    document.getElementById("cp-iv").textContent=callIvWeighted>0?(callIvWeighted*100).toFixed(1)+"%":"—";
    document.getElementById("cp-iv-sub").textContent=callIvWeighted>0?(callIvWeighted>.45?"🔴 elevated — speculative flow":callIvWeighted>.3?"🟡 normal call IV":"🟢 low call IV"):"";

    const weightedPutStrike=puts.reduce((sum,c)=>sum+(c.details?.strike_price??0)*(c.day?.volume??0),0)/putVolumeTotal;
    const weightedPutPrice=puts.reduce((sum,c)=>sum+(c.last_trade?.price??0)*(c.day?.volume??0),0)/putVolumeTotal;
    const putItmVolume=puts.reduce((sum,c)=>spyPrice&&(c.details?.strike_price??0)>spyPrice?sum+(c.day?.volume??0):sum,0);
    const putItmFraction=pVol>0?putItmVolume/pVol:0;
    const putTheta=puts.reduce((sum,c)=>sum+Math.abs(c.greeks?.theta??0)*(c.day?.volume??0)*100,0);
    const largestPut=puts.reduce((best,c)=>{const premium=rowP(c);return premium>(best?.prem??0)?{strike:c.details?.strike_price,prem:premium}:best;},null);
    const putIvWeighted=puts.reduce((sum,c)=>sum+(c.implied_volatility??0)*(c.day?.volume??0),0)/putVolumeTotal;

    document.getElementById("pp-wapp").textContent=weightedPutPrice>0?`$${weightedPutPrice.toFixed(2)} avg · $${weightedPutStrike.toFixed(1)} center`:"—";
    document.getElementById("pp-itm-fill").style.width=(putItmFraction*100).toFixed(1)+"%";
    document.getElementById("pp-itm").textContent=`ITM ${(putItmFraction*100).toFixed(0)}%`;
    document.getElementById("pp-otm").textContent=`OTM ${((1-putItmFraction)*100).toFixed(0)}%`;
    document.getElementById("pp-theta").textContent=putTheta>0?fD(putTheta)+"/day":"—";
    document.getElementById("pp-largest").textContent=largestPut?.prem>0?`${fD(largestPut.prem)} @ $${largestPut.strike}`:"—";
    document.getElementById("pp-iv").textContent=putIvWeighted>0?(putIvWeighted*100).toFixed(1)+"%":"—";
    document.getElementById("pp-iv-sub").textContent=putIvWeighted>0?(putIvWeighted>.45?"🔴 elevated — heavy hedging":putIvWeighted>.3?"🟡 normal put IV":"🟢 low put IV"):"";

    updatePremiumWallDisplays(calls,puts);
    renderCharts(calls,puts);
  }
  return;

  // ─── Put Intelligence metrics ──────────────────────────────────────────────
  const pVolTot = pVol || 1;
  const cVolTot = cVol || 1;

  // ─── Call Intelligence metrics ─────────────────────────────────────────────
  // Call Wall: max OI strike
  const callWall = calls.reduce((best,c) => {
    const oi = c.open_interest ?? 0;
    return oi > (best?.oi ?? 0) ? { strike: c.details?.strike_price, oi } : best;
  }, null);

  // Volume-weighted avg call strike & price (WACP)
  const waCallStrike = calls.reduce((s,c) => s + (c.details?.strike_price??0)*(c.day?.volume??0),0) / cVolTot;
  const waCallPrice  = calls.reduce((s,c) => s + (c.last_trade?.price??0)*(c.day?.volume??0),0) / cVolTot;

  // ITM vs OTM calls (ITM call = strike < spyPrice)
  const itmCallVol = calls.reduce((s,c) => spyPrice&&(c.details?.strike_price??0)<spyPrice ? s+(c.day?.volume??0) : s, 0);
  const cITMFrac   = cVol > 0 ? itmCallVol / cVol : 0;

  // Call theta burn / day
  const cTheta = calls.reduce((s,c) => s + Math.abs(c.greeks?.theta??0)*(c.day?.volume??0)*100, 0);

  // Largest single call block
  const largestCall = calls.reduce((best,c) => {
    const p=rowP(c); return p>(best?.prem??0)?{strike:c.details?.strike_price,prem:p}:best;
  }, null);

  // Avg call IV (vol-weighted)
  const cIVW = calls.reduce((s,c) => s + (c.implied_volatility??0)*(c.day?.volume??0),0) / cVolTot;

  // Call sweeps (vol/OI >= 2x)
  const callSweeps = calls
    .filter(c => (c.open_interest??0)>0 && (c.day?.volume??0)/c.open_interest >= 2)
    .sort((a,b) => (b.day?.volume??0)/(b.open_interest||1) - (a.day?.volume??0)/(a.open_interest||1));

  // Top 5 call strikes by OI
  const topCallOI = [...calls].filter(c=>(c.open_interest??0)>0)
    .sort((a,b)=>(b.open_interest??0)-(a.open_interest??0)).slice(0,5);

  // Top 3 call strikes by aggregate ask in $ (ask × ask_size × 100 = notional)
  const askNotional = c => (c.last_quote?.ask??0) * (c.last_quote?.ask_size??0) * 100;
  // Dollar-notional of OI = (last price ?? midpoint) × OI × 100
  const oiNotional  = c => (c.last_trade?.price ?? c.last_quote?.midpoint ?? 0) * (c.open_interest??0) * 100;
  const topCallAsk = [...calls].filter(c => askNotional(c) > 0)
    .sort((a,b) => askNotional(b) - askNotional(a))
    .slice(0,3);

  // ── Populate premium tab call card extras ─────────────────────────────────
  if(callWall){
    document.getElementById("cw-strike").textContent = "$"+callWall.strike;
    document.getElementById("cw-oi").textContent = "OI: "+fN(callWall.oi)+" contracts";
    const dist = spyPrice ? (callWall.strike - spyPrice).toFixed(2) : null;
    const dEl  = document.getElementById("cw-dist");
    dEl.textContent = dist ? (dist>0 ? "\u25b2 $"+dist+" above SPY" : "\u25bc $"+Math.abs(dist)+" below SPY") : "";
    dEl.style.color = dist>0 ? "var(--green)" : "var(--red)";
  }
  document.getElementById("cp-wacp").textContent = waCallPrice>0 ? "$"+waCallPrice.toFixed(2)+" avg \xb7 $"+waCallStrike.toFixed(1)+" center" : "\u2014";
  document.getElementById("cp-itm-fill").style.width = (cITMFrac*100).toFixed(1)+"%";
  document.getElementById("cp-itm").textContent = "ITM "+(cITMFrac*100).toFixed(0)+"%";
  document.getElementById("cp-otm").textContent  = "OTM "+((1-cITMFrac)*100).toFixed(0)+"%";
  document.getElementById("cp-theta").textContent = cTheta>0 ? fD(cTheta)+"/day" : "\u2014";
  document.getElementById("cp-largest").textContent = largestCall?.prem>0 ? fD(largestCall.prem)+" @ $"+largestCall.strike : "\u2014";
  document.getElementById("cp-iv").textContent = cIVW>0 ? (cIVW*100).toFixed(1)+"%" : "\u2014";
  const cIVLabel = cIVW>.45?"🔴 elevated \u2014 speculative flow":cIVW>.3?"🟡 normal call IV":"🟢 low call IV";
  document.getElementById("cp-iv-sub").textContent = cIVW>0 ? cIVLabel : "";

  // ── Populate CALL INTELLIGENCE panel ─────────────────────────────────────
  if(callWall){
    document.getElementById("ci-wall").textContent = "$"+callWall.strike;
    document.getElementById("ci-wall-sub").textContent = "OI: "+fN(callWall.oi)+" \xb7 key resistance";
  }
  document.getElementById("ci-sweeps").textContent = callSweeps.length || "0";
  document.getElementById("ci-sweeps").style.color = callSweeps.length>=3?"var(--green)":callSweeps.length>=1?"var(--amber)":"var(--dim)";
  document.getElementById("ci-wastr").textContent = waCallStrike>0 ? "$"+waCallStrike.toFixed(1) : "\u2014";
  document.getElementById("ci-iv").textContent = cIVW>0 ? (cIVW*100).toFixed(1)+"%" : "\u2014";
  document.getElementById("ci-iv-sub").textContent = cIVW>.45?"elevated \xb7 speculation":cIVW>.3?"normal":"low call IV";

  // Top call OI bar chart
  const topCOIEl = document.getElementById("ci-top-oi"); topCOIEl.innerHTML="";
  const maxTopCOI = Math.max(...topCallOI.map(c=>c.open_interest??0), 1);
  topCallOI.forEach(c => {
    const oi=c.open_interest??0, pct=(oi/maxTopCOI*100).toFixed(1);
    const isWall = callWall && c.details?.strike_price === callWall.strike;
    const dist   = spyPrice ? (+(c.details?.strike_price??0) - spyPrice).toFixed(1) : null;
    const notional = oiNotional(c);
    const row = document.createElement("div");
    row.style.cssText="display:flex;align-items:center;gap:8px;margin-bottom:5px";
    row.innerHTML="<span class='mono' style='font-size:9px;width:48px;text-align:right;color:"+(isWall?"var(--green)":"var(--text)")+";font-weight:"+(isWall?700:400)+"'>$"+c.details?.strike_price+"</span>"
      +"<div style='flex:1;height:9px;background:var(--dim);border-radius:2px;position:relative;overflow:hidden'>"
      +"<div style='position:absolute;left:0;top:0;height:100%;width:"+pct+"%;background:"+(isWall?"rgba(52,211,153,.9)":"rgba(52,211,153,.5)")+";border-radius:2px;transition:width .5s'></div></div>"
      +"<span class='mono' style='font-size:9px;width:74px;text-align:right;color:"+(isWall?"var(--green)":"var(--bright)")+";font-weight:"+(isWall?700:600)+"'>"
      +(notional>0?fD(notional):"\u2014")
      +"</span>"
      +"<span class='mono' style='font-size:8px;width:80px;color:"+(isWall?"var(--green)":"var(--dim)")+"'>"
      +fN(oi)+" OI"+(isWall?" \ud83e\uddf1":"")+(dist?" \xb7"+(+dist>=0?"\u25b2":"\u25bc")+Math.abs(dist):"")+
      "</span>";
    topCOIEl.appendChild(row);
  });
  if(!topCallOI.length) topCOIEl.innerHTML="<div style='font-family:Courier New,monospace;font-size:10px;color:var(--dim);padding:8px 0'>No call OI data yet</div>";

  // Top 3 call aggregate ask in $
  const topCAskEl = document.getElementById("ci-top-ask"); topCAskEl.innerHTML="";
  const maxCAskN = Math.max(...topCallAsk.map(askNotional), 1);
  topCallAsk.forEach(c => {
    const sz = c.last_quote?.ask_size??0;
    const ask = c.last_quote?.ask;
    const notional = askNotional(c);
    const pct = (notional/maxCAskN*100).toFixed(1);
    const row = document.createElement("div");
    row.style.cssText="display:flex;align-items:center;gap:8px;margin-bottom:5px";
    row.innerHTML="<span class='mono' style='font-size:9px;width:48px;text-align:right;color:var(--green);font-weight:700'>$"+c.details?.strike_price+"</span>"
      +"<div style='flex:1;height:9px;background:var(--dim);border-radius:2px;position:relative;overflow:hidden'>"
      +"<div style='position:absolute;left:0;top:0;height:100%;width:"+pct+"%;background:rgba(52,211,153,.55);border-radius:2px;transition:width .5s'></div></div>"
      +"<span class='mono' style='font-size:9px;width:90px;color:var(--green);font-weight:700;text-align:right'>"
      +fD(notional)
      +"</span>"
      +"<span class='mono' style='font-size:8px;width:78px;color:var(--dim)'>"
      +fN(sz)+"\xd7"+(ask!=null?" @ $"+(+ask).toFixed(2):"")
      +"</span>";
    topCAskEl.appendChild(row);
  });
  if(!topCallAsk.length) topCAskEl.innerHTML="<div style='font-family:Courier New,monospace;font-size:10px;color:var(--dim);padding:8px 0'>No quote depth data yet</div>";

  // Call sweep list
  const cSwpBox = document.getElementById("ci-sweep-box");
  if(callSweeps.length>0){
    cSwpBox.style.display="block";
    const cSwpList = document.getElementById("ci-sweep-list"); cSwpList.innerHTML="";
    callSweeps.slice(0,6).forEach(c => {
      const ratio=((c.day?.volume??0)/(c.open_interest||1)).toFixed(1);
      const div=document.createElement("div");
      div.style.cssText="display:flex;align-items:center;gap:6px;padding:4px 0;border-bottom:1px solid var(--border)";
      div.innerHTML="<span style='color:var(--green);font-size:11px'>\u25b2</span>"
        +"<span class='mono' style='font-size:9px;color:var(--green);font-weight:700'>$"+c.details?.strike_price+"</span>"
        +"<span class='mono' style='font-size:8px;color:var(--text);flex:1'>Vol "+fN(c.day?.volume??0)+" / OI "+fN(c.open_interest??0)+"</span>"
        +"<span class='mono' style='font-size:9px;color:var(--amber);font-weight:700'>"+ratio+"\xd7 sweep</span>"
        +(rowP(c)>=100000?"<span class='mono' style='font-size:8px;color:var(--amber)'>"+fD(rowP(c))+"</span>":"");
      cSwpList.appendChild(div);
    });
  } else { cSwpBox.style.display="none"; }

  // Put Wall: max OI strike
  const putWall = puts.reduce((best,c) => {
    const oi = c.open_interest ?? 0;
    return oi > (best?.oi ?? 0) ? { strike: c.details?.strike_price, oi } : best;
  }, null);

  // Volume-weighted avg put strike & price
  const waPutStrike = puts.reduce((s,c) => s + (c.details?.strike_price??0)*(c.day?.volume??0),0) / pVolTot;
  const waPutPrice  = puts.reduce((s,c) => s + (c.last_trade?.price??0)*(c.day?.volume??0),0) / pVolTot;

  // ITM vs OTM puts (ITM = strike > spyPrice)
  const itmPutVol = puts.reduce((s,c) => spyPrice&&(c.details?.strike_price??0)>spyPrice ? s+(c.day?.volume??0) : s, 0);
  const otmPutVol = pVol - itmPutVol;
  const itmFrac   = pVol > 0 ? itmPutVol / pVol : 0;

  // Theta burn / day (sum |theta| * vol * 100)
  const pTheta = puts.reduce((s,c) => s + Math.abs(c.greeks?.theta??0)*(c.day?.volume??0)*100, 0);

  // Largest single put block by premium
  const largestPut = puts.reduce((best,c) => {
    const p=rowP(c); return p>(best?.prem??0)?{strike:c.details?.strike_price,prem:p}:best;
  }, null);

  // Avg put IV (vol-weighted)
  const pIVW = puts.reduce((s,c) => s + (c.implied_volatility??0)*(c.day?.volume??0),0) / pVolTot;

  // Put sweeps (vol/OI ≥ 2×)
  const putSweeps = puts
    .filter(c => (c.open_interest??0)>0 && (c.day?.volume??0)/c.open_interest >= 2)
    .sort((a,b) => (b.day?.volume??0)/(b.open_interest||1) - (a.day?.volume??0)/(a.open_interest||1));

  // Top 5 put strikes by OI
  const topPutOI = [...puts].filter(c=>(c.open_interest??0)>0)
    .sort((a,b)=>(b.open_interest??0)-(a.open_interest??0)).slice(0,5);

  // Top 3 put strikes by aggregate ask in $ (ask × ask_size × 100 = notional)
  // (askNotional helper defined in the call block above)
  const topPutAsk = [...puts].filter(c => askNotional(c) > 0)
    .sort((a,b) => askNotional(b) - askNotional(a))
    .slice(0,3);

  // ── Populate premium tab put card extras ──────────────────────────────────
  document.getElementById("pp-wapp").textContent = waPutPrice > 0 ? `$${waPutPrice.toFixed(2)} avg · $${waPutStrike.toFixed(1)} center` : "—";
  document.getElementById("pp-itm-fill").style.width = (itmFrac*100).toFixed(1)+"%";
  document.getElementById("pp-itm").textContent = `ITM ${(itmFrac*100).toFixed(0)}%`;
  document.getElementById("pp-otm").textContent  = `OTM ${((1-itmFrac)*100).toFixed(0)}%`;
  document.getElementById("pp-theta").textContent = pTheta>0 ? fD(pTheta)+"/day" : "—";
  document.getElementById("pp-largest").textContent = largestPut?.prem > 0 ? `${fD(largestPut.prem)} @ $${largestPut.strike}` : "—";
  document.getElementById("pp-iv").textContent = pIVW>0 ? (pIVW*100).toFixed(1)+"%" : "—";
  const ivLabel = pIVW>.45?"🔴 elevated — heavy hedging":pIVW>.3?"🟡 normal put IV":"🟢 low put IV";
  document.getElementById("pp-iv-sub").textContent = pIVW>0 ? ivLabel : "";

  // ── Populate PUT INTELLIGENCE panel ───────────────────────────────────────
  if(putWall){
    document.getElementById("pi-wall").textContent = "$"+putWall.strike;
    document.getElementById("pi-wall-sub").textContent = `OI: ${fN(putWall.oi)} · key support`;
  }
  document.getElementById("pi-sweeps").textContent = putSweeps.length || "0";
  document.getElementById("pi-sweeps").style.color = putSweeps.length>=3?"var(--red)":putSweeps.length>=1?"var(--amber)":"var(--dim)";
  document.getElementById("pi-wastr").textContent = waPutStrike>0 ? "$"+waPutStrike.toFixed(1) : "—";
  document.getElementById("pi-iv").textContent = pIVW>0 ? (pIVW*100).toFixed(1)+"%" : "—";
  document.getElementById("pi-iv-sub").textContent = pIVW>.45?"elevated · downside hedging":pIVW>.3?"normal":"low put IV";

  // Top put OI bar chart
  const topOIEl = document.getElementById("pi-top-oi"); topOIEl.innerHTML="";
  const maxTopOI = Math.max(...topPutOI.map(c=>c.open_interest??0), 1);
  topPutOI.forEach(c => {
    const oi = c.open_interest??0, pct=(oi/maxTopOI*100).toFixed(1);
    const isWall = putWall && c.details?.strike_price === putWall.strike;
    const dist   = spyPrice ? (spyPrice - (c.details?.strike_price??0)).toFixed(1) : null;
    const notional = oiNotional(c);
    const row = document.createElement("div");
    row.style.cssText="display:flex;align-items:center;gap:8px;margin-bottom:5px";
    row.innerHTML=`
      <span class="mono" style="font-size:9px;width:48px;text-align:right;color:${isWall?"var(--red)":"var(--text)"};font-weight:${isWall?700:400}">$${c.details?.strike_price}</span>
      <div style="flex:1;height:9px;background:var(--dim);border-radius:2px;position:relative;overflow:hidden">
        <div style="position:absolute;left:0;top:0;height:100%;width:${pct}%;background:${isWall?"rgba(248,113,113,.9)":"rgba(248,113,113,.5)"};border-radius:2px;transition:width .5s"></div>
      </div>
      <span class="mono" style="font-size:9px;width:74px;text-align:right;color:${isWall?"var(--red)":"var(--bright)"};font-weight:${isWall?700:600}">${notional>0?fD(notional):"\u2014"}</span>
      <span class="mono" style="font-size:8px;width:80px;color:${isWall?"var(--red)":"var(--dim)"}">
        ${fN(oi)} OI${isWall?" 🧱":""}${dist?" ·"+(dist>0?"▲":"▼")+Math.abs(dist):""}
      </span>`;
    topOIEl.appendChild(row);
  });
  if(!topPutOI.length) topOIEl.innerHTML='<div style="font-family:Courier New,monospace;font-size:10px;color:var(--dim);padding:8px 0">No put OI data yet</div>';

  // Top 3 put aggregate ask in $
  const topPAskEl = document.getElementById("pi-top-ask"); topPAskEl.innerHTML="";
  const maxPAskN = Math.max(...topPutAsk.map(askNotional), 1);
  topPutAsk.forEach(c => {
    const sz = c.last_quote?.ask_size??0;
    const ask = c.last_quote?.ask;
    const notional = askNotional(c);
    const pct = (notional/maxPAskN*100).toFixed(1);
    const row = document.createElement("div");
    row.style.cssText="display:flex;align-items:center;gap:8px;margin-bottom:5px";
    row.innerHTML=`
      <span class="mono" style="font-size:9px;width:48px;text-align:right;color:var(--red);font-weight:700">$${c.details?.strike_price}</span>
      <div style="flex:1;height:9px;background:var(--dim);border-radius:2px;position:relative;overflow:hidden">
        <div style="position:absolute;left:0;top:0;height:100%;width:${pct}%;background:rgba(248,113,113,.55);border-radius:2px;transition:width .5s"></div>
      </div>
      <span class="mono" style="font-size:9px;width:90px;color:var(--red);font-weight:700;text-align:right">${fD(notional)}</span>
      <span class="mono" style="font-size:8px;width:78px;color:var(--dim)">${fN(sz)}\xd7${ask!=null?" @ $"+(+ask).toFixed(2):""}</span>`;
    topPAskEl.appendChild(row);
  });
  if(!topPutAsk.length) topPAskEl.innerHTML='<div style="font-family:Courier New,monospace;font-size:10px;color:var(--dim);padding:8px 0">No quote depth data yet</div>';

  // Put sweep list
  const swpBox = document.getElementById("pi-sweep-box");
  if(putSweeps.length>0){
    swpBox.style.display="block";
    const swpList = document.getElementById("pi-sweep-list"); swpList.innerHTML="";
    putSweeps.slice(0,6).forEach(c => {
      const ratio = ((c.day?.volume??0)/(c.open_interest||1)).toFixed(1);
      const div   = document.createElement("div");
      div.style.cssText="display:flex;align-items:center;gap:6px;padding:4px 0;border-bottom:1px solid var(--border)";
      div.innerHTML=`
        <span style="color:var(--red);font-size:11px">▼</span>
        <span class="mono" style="font-size:9px;color:var(--red);font-weight:700">$${c.details?.strike_price}</span>
        <span class="mono" style="font-size:8px;color:var(--text);flex:1">Vol ${fN(c.day?.volume??0)} / OI ${fN(c.open_interest??0)}</span>
        <span class="mono" style="font-size:9px;color:var(--amber);font-weight:700">${ratio}× sweep</span>
        ${rowP(c)>=100000?'<span class="mono" style="font-size:8px;color:var(--amber)">'+fD(rowP(c))+'</span>':""}`;
      swpList.appendChild(div);
    });
  } else { swpBox.style.display="none"; }
  document.getElementById("nd-call").textContent=fNS(cDelta);
  document.getElementById("nd-put").textContent=fNS(pDelta);
  document.getElementById("nd-cs").textContent="positive delta from calls";
  document.getElementById("nd-ps").textContent="negative delta from puts";
  document.getElementById("nd-net").textContent=(netD>=0?"+":"")+fNS(netD);
  document.getElementById("nd-net").style.color=netD>0?"var(--green)":netD<0?"var(--red)":"var(--amber)";
  document.getElementById("nd-bias").textContent=netD>0?"Net long (bullish)":netD<0?"Net short (bearish)":"Neutral";
  document.getElementById("nd-bias").style.color=netD>0?"var(--green)":netD<0?"var(--red)":"var(--amber)";
  document.getElementById("nd-gamma").textContent=fNS(cGamma+pGamma);

  updatePremiumWallDisplays(calls, puts);

  // ── NET GEX ──────────────────────────────────────────────────────────────────
  // GEX = gamma × OI × 100 × S²/100  (per contract, $-notional)
  // Calls: dealers typically short calls → long gamma → positive GEX
  // Puts:  dealers typically long puts  → short gamma → negative GEX
  const S2 = spyPrice ? spyPrice * spyPrice / 100 : 1;
  const gexByStrike = {};
  calls.forEach(c => {
    const s = c.details?.strike_price; if(!s) return;
    const g = (c.greeks?.gamma ?? 0) * (c.open_interest ?? 0) * 100 * S2;
    if(!gexByStrike[s]) gexByStrike[s] = {s, cg:0, pg:0};
    gexByStrike[s].cg += g;
  });
  puts.forEach(c => {
    const s = c.details?.strike_price; if(!s) return;
    const g = (c.greeks?.gamma ?? 0) * (c.open_interest ?? 0) * 100 * S2;
    if(!gexByStrike[s]) gexByStrike[s] = {s, cg:0, pg:0};
    gexByStrike[s].pg += g;
  });
  const gexRows = Object.values(gexByStrike).sort((a,b)=>b.s-a.s);
  const totalCallGEX = gexRows.reduce((t,r)=>t+r.cg, 0);
  const totalPutGEX  = gexRows.reduce((t,r)=>t+r.pg, 0);
  const netGEX = totalCallGEX - totalPutGEX;

  // Format GEX in $M / $B
  const fGEX = v => {
    const abs=Math.abs(v);
    const s=v>=0?"+":"-";
    if(abs>=1e9) return s+"$"+(abs/1e9).toFixed(2)+"B";
    if(abs>=1e6) return s+"$"+(abs/1e6).toFixed(0)+"M";
    return s+"$"+(abs/1e3).toFixed(0)+"K";
  };

  document.getElementById("gex-net").textContent = fGEX(netGEX);
  document.getElementById("gex-net").style.color = netGEX>0?"var(--green)":netGEX<0?"var(--red)":"var(--amber)";
  document.getElementById("gex-call").textContent = fGEX(totalCallGEX);
  document.getElementById("gex-put").textContent  = "-"+fGEX(totalPutGEX).replace(/^[+-]/,"");

  // GEX regime
  let gexRegime, gexSub;
  if(netGEX > 5e8)       { gexRegime="POSITIVE · PINNING";  gexSub="Dealers buying dips / selling rips\nExpect mean-reversion · tight range"; }
  else if(netGEX > 0)    { gexRegime="POSITIVE · MILD";     gexSub="Light dealer hedging dampens moves\nModerate drift possible"; }
  else if(netGEX > -5e8) { gexRegime="NEGATIVE · MILD";     gexSub="Dealers amplifying moves slightly\nWatch for momentum continuation"; }
  else                   { gexRegime="NEGATIVE · EXPLOSIVE"; gexSub="Dealers short gamma — fuel for big moves\nHigh risk of directional acceleration"; }
  document.getElementById("gex-regime").textContent = gexRegime;
  document.getElementById("gex-regime").style.color = netGEX>0?"var(--green)":"var(--red)";
  document.getElementById("gex-regime-sub").textContent = gexSub;
  document.getElementById("gex-net-sub").textContent = netGEX>0?"Dealers hedging stabilizes price":"Dealer hedging amplifies moves";
  document.getElementById("gex-net-sub").style.color = netGEX>0?"var(--green)":"var(--red)";

  // GEX by-strike ladder
  const gexLadder = document.getElementById("gex-ladder"); gexLadder.innerHTML="";
  const nearStrikes = gexRows.filter(r=>!spyPrice||Math.abs(r.s-spyPrice)<=20);
  const maxGEX = Math.max(...nearStrikes.map(r=>Math.max(r.cg,r.pg)),1);
  // find largest walls and flip point
  let bigCallWall=null, bigPutWall=null;
  let flipStrike=null, prevNetSign=null;
  // iterate top→bottom for flip detection
  const sorted4flip=[...gexRows].sort((a,b)=>b.s-a.s);
  for(const r of sorted4flip){
    const n=r.cg-r.pg;
    if(prevNetSign!==null && Math.sign(n)!==prevNetSign && !flipStrike)
      flipStrike=r.s;
    prevNetSign=Math.sign(n);
  }
  nearStrikes.forEach(r=>{
    if(!bigCallWall||r.cg>bigCallWall.cg) bigCallWall=r;
    if(!bigPutWall ||r.pg>bigPutWall.pg)  bigPutWall=r;
    const isATM=spyPrice&&Math.abs(r.s-spyPrice)<1.5;
    const cw=(r.cg/maxGEX*48).toFixed(1), pw=(r.pg/maxGEX*48).toFixed(1);
    const netR=r.cg-r.pg;
    const rowCol=netR>0?"#34d399":netR<0?"#f87171":"#fbbf24";
    const div=document.createElement("div");
    div.className="sk-row"+(isATM?" sk-atm":"");
    div.style.border=isATM?"1px solid rgba(56,189,248,.25)":"1px solid transparent";
    div.innerHTML=`<span class="sk-lbl" style="color:${rowCol}">$${r.s}</span>
      <div class="sk-track">
        <div class="sk-put"  style="width:${pw}%;opacity:.85"></div>
        <div class="sk-call" style="width:${cw}%;opacity:.85"></div>
        <div class="sk-mid"></div>
      </div>
      <span class="sk-vols" style="color:${rowCol};font-size:8px">${fGEX(r.cg-r.pg)}</span>
      ${isATM?'<span class="mono" style="font-size:8px;color:var(--accent);flex-shrink:0">◄ATM</span>':''}`;
    gexLadder.appendChild(div);
  });

  document.getElementById("gex-cwall").textContent = bigCallWall ? `$${bigCallWall.s} · ${fGEX(bigCallWall.cg)}` : "—";
  document.getElementById("gex-pwall").textContent = bigPutWall  ? `$${bigPutWall.s} · ${fGEX(bigPutWall.pg)}`  : "—";
  document.getElementById("gex-flip").textContent  = flipStrike  ? `$${flipStrike}` : "—";

  // ── NET VEX ──────────────────────────────────────────────────────────────────
  // VEX = vega × OI × 100  (vega is per 1% IV change, 100 shares per contract)
  // Both calls and puts have positive vega; net VEX (call − put) shows skew of
  // vol exposure: positive = upside vol bid, negative = put-skew / downside vol bid.
  const vexByStrike = {};
  calls.forEach(c => {
    const s = c.details?.strike_price; if(!s) return;
    const v = (c.greeks?.vega ?? 0) * (c.open_interest ?? 0) * 100;
    if(!vexByStrike[s]) vexByStrike[s] = {s, cv:0, pv:0};
    vexByStrike[s].cv += v;
  });
  puts.forEach(c => {
    const s = c.details?.strike_price; if(!s) return;
    const v = (c.greeks?.vega ?? 0) * (c.open_interest ?? 0) * 100;
    if(!vexByStrike[s]) vexByStrike[s] = {s, cv:0, pv:0};
    vexByStrike[s].pv += v;
  });
  const vexRows = Object.values(vexByStrike).sort((a,b)=>b.s-a.s);
  const totalCallVEX = vexRows.reduce((t,r)=>t+r.cv, 0);
  const totalPutVEX  = vexRows.reduce((t,r)=>t+r.pv, 0);
  const netVEX = totalCallVEX - totalPutVEX;
  const totalVEX = totalCallVEX + totalPutVEX;

  // Reuse fGEX formatter (same $ scaling)
  const fVEX = fGEX;

  document.getElementById("vex-net").textContent = fVEX(netVEX);
  document.getElementById("vex-net").style.color = netVEX>0?"var(--green)":netVEX<0?"var(--red)":"var(--amber)";
  document.getElementById("vex-call").textContent = "+"+fVEX(totalCallVEX).replace(/^[+-]/,"");
  document.getElementById("vex-put").textContent  = "+"+fVEX(totalPutVEX).replace(/^[+-]/,"");

  // VEX regime — based on net asymmetry between call vega and put vega
  // Thresholds scale with total VEX so they adapt across DTE / chain breadth
  const vexAbs = Math.abs(netVEX);
  const vexRatio = totalVEX>0 ? vexAbs/totalVEX : 0;
  let vexRegime, vexSub;
  if(netVEX > 0 && vexRatio > 0.20)      { vexRegime="CALL-SKEW · UPSIDE VOL BID"; vexSub="Call vega dominates — IV sensitive to upside\nMomentum / squeeze risk if rally accelerates"; }
  else if(netVEX > 0)                    { vexRegime="MILD CALL-SKEW";              vexSub="Slight upside vol bias\nVol roughly balanced across the chain"; }
  else if(netVEX < 0 && vexRatio > 0.20) { vexRegime="PUT-SKEW · DOWNSIDE VOL BID"; vexSub="Put vega dominates — classic hedging skew\nIV likely to expand on a sell-off"; }
  else                                   { vexRegime="MILD PUT-SKEW";               vexSub="Slight downside vol bias\nVol roughly balanced across the chain"; }
  document.getElementById("vex-regime").textContent = vexRegime;
  document.getElementById("vex-regime").style.color = netVEX>0?"var(--green)":"var(--red)";
  document.getElementById("vex-regime-sub").textContent = vexSub;
  document.getElementById("vex-net-sub").textContent = netVEX>0?"Calls hold more vol exposure":"Puts hold more vol exposure";
  document.getElementById("vex-net-sub").style.color = netVEX>0?"var(--green)":"var(--red)";

  // VEX by-strike ladder
  const vexLadder = document.getElementById("vex-ladder"); vexLadder.innerHTML="";
  const nearVexStrikes = vexRows.filter(r=>!spyPrice||Math.abs(r.s-spyPrice)<=20);
  const maxVEX = Math.max(...nearVexStrikes.map(r=>Math.max(r.cv,r.pv)),1);
  let bigCallVWall=null, bigPutVWall=null;
  nearVexStrikes.forEach(r=>{
    if(!bigCallVWall||r.cv>bigCallVWall.cv) bigCallVWall=r;
    if(!bigPutVWall ||r.pv>bigPutVWall.pv)  bigPutVWall=r;
    const isATM=spyPrice&&Math.abs(r.s-spyPrice)<1.5;
    const cw=(r.cv/maxVEX*48).toFixed(1), pw=(r.pv/maxVEX*48).toFixed(1);
    const netR=r.cv-r.pv;
    const rowCol=netR>0?"#34d399":netR<0?"#f87171":"#fbbf24";
    const div=document.createElement("div");
    div.className="sk-row"+(isATM?" sk-atm":"");
    div.style.border=isATM?"1px solid rgba(56,189,248,.25)":"1px solid transparent";
    div.innerHTML=`<span class="sk-lbl" style="color:${rowCol}">$${r.s}</span>
      <div class="sk-track">
        <div class="sk-put"  style="width:${pw}%;opacity:.85"></div>
        <div class="sk-call" style="width:${cw}%;opacity:.85"></div>
        <div class="sk-mid"></div>
      </div>
      <span class="sk-vols" style="color:${rowCol};font-size:8px">${fVEX(r.cv-r.pv)}</span>
      ${isATM?'<span class="mono" style="font-size:8px;color:var(--accent);flex-shrink:0">◄ATM</span>':''}`;
    vexLadder.appendChild(div);
  });

  document.getElementById("vex-cwall").textContent = bigCallVWall ? `$${bigCallVWall.s} · ${fVEX(bigCallVWall.cv).replace(/^\+/,"")}` : "—";
  document.getElementById("vex-pwall").textContent = bigPutVWall  ? `$${bigPutVWall.s} · ${fVEX(bigPutVWall.pv).replace(/^\+/,"")}`  : "—";
  document.getElementById("vex-total").textContent = fVEX(totalVEX).replace(/^\+/,"");

  // charts
  renderCharts(calls,puts);
}

function setBar(fillId,valId,imb,txt){
  const fill=document.getElementById(fillId);
  const pct=Math.abs(imb)*50;
  const col=imb>.05?"#34d399":imb<-.05?"#f87171":"#fbbf24";
  fill.style.width=pct+"%";
  fill.style.background=col;
  fill.style.left=imb>0?"50%":"";
  fill.style.right=imb<0?"50%":"";
  if(imb<0){fill.style.right="50%";fill.style.left="";}else{fill.style.left="50%";fill.style.right="";}
  document.getElementById(valId).textContent=txt;
  document.getElementById(valId).style.color=col;
}

function setMeter(putId,callId,imb){
  document.getElementById(callId).style.width=Math.max(0,imb)*50+"%";
  document.getElementById(putId).style.width=Math.max(0,-imb)*50+"%";
}

function mkRow(c,idx){
  const det=c.details||{},isC=det.contract_type==="call",col=isC?"#34d399":"#f87171";
  const vol=c.day?.volume,lp=c.last_trade?.price??c.last_quote?.midpoint,prem=rowP(c);
  const delta=c.greeks?.delta,iv=c.implied_volatility,oi=c.open_interest;
  const voI=vol&&oi?(vol/oi).toFixed(2):null,isW=prem>=500000;
  const ivCol=iv?iv>.5?"#f87171":iv>.3?"#fbbf24":"#afc2d3":"#7f96ab";
  const topCls=idx===0?" top1":idx===1?" top2":idx===2?" top3":"";
  const rankBadge=idx===0?`<span class="rank-badge rank-1">#1</span>`:idx===1?`<span class="rank-badge rank-2">#2</span>`:idx===2?`<span class="rank-badge rank-3">#3</span>`:"";
  const d=document.createElement("div");
  d.className="frow"+(isW?" wh":"")+topCls;
  d.style.background=isW?"rgba(251,191,36,.06)":idx<3?"":idx%2===1?"rgba(26,40,64,.2)":"transparent";
  d.style.borderLeft=isW?"2px solid var(--amber)":"";
  d.innerHTML=`<span style="color:${col};font-size:12px">${isC?"▲":"▼"}${rankBadge}</span>
    <span style="color:${col};font-size:8px;font-weight:700;padding:1px 4px;background:${col}18;border-radius:3px">${isC?"CALL":"PUT"}</span>
    <span style="color:#d8e6f5;font-weight:600">${det.strike_price?"$"+det.strike_price:"—"}</span>
    <span style="color:${lp?"#d8e6f5":"#7f96ab"}">${lp?"$"+lp.toFixed(2):"—"}</span>
    <span style="color:${isW?"#fbbf24":"#7a8ba8"};font-weight:${isW?700:400}">${fD(prem)}</span>
    <span style="color:#7a8ba8">${fN(vol)}</span>
    <span style="color:#9fb4c8;font-size:9px">${fN(oi)}</span>
    <span style="color:${ivCol};font-size:9px">${iv?fP(iv):"—"}</span>
    <span style="color:${voI>1.5?"#fbbf24":voI>1?"#fb923c":"#9fb4c8"};font-size:9px;font-weight:${voI>1.5?700:400}">${voI??"—"}</span>
    <span style="color:${delta==null?"#7f96ab":Math.abs(delta)>.5?"#d8e6f5":"#afc2d3"};font-size:9px">${delta!=null?delta.toFixed(2):"—"}</span>`;
  return d;
}

function renderRows(id,rows,emptyMsg){
  const el=document.getElementById(id); el.innerHTML="";
  if(!rows.length){el.innerHTML=`<div class="fempty">${emptyMsg}</div>`;return;}
  const f=document.createDocumentFragment(); rows.forEach((c,i)=>f.appendChild(mkRow(c,i))); el.appendChild(f);
}

function pressureLiveMark(p){
  const history = p.sym ? (optionQuoteMap.get(p.sym) || []) : [];
  const q = history.length ? history[history.length-1] : null;
  if(!q) return {mark:null,exitPrice:null,bid:null,ask:null,ageMs:null,stale:true};
  const bid=Number(q.bid||0), ask=Number(q.ask||0);
  const mark = bid>0 && ask>0 ? (bid+ask)/2 : (bid||ask||null);
  // Use the executable side for estimated liquidation P&L, not the midpoint:
  // an ask-side buyer can currently sell at bid; a bid-side seller can buy back at ask.
  let exitPrice=null;
  if(p.execution==="ASK BUY") exitPrice=bid>0?bid:null;
  else if(p.execution==="BID SELL") exitPrice=ask>0?ask:null;
  const ageMs = Math.max(0,(Date.now()-fTS(q.ts)));
  return {mark:Number.isFinite(mark)?mark:null,exitPrice:Number.isFinite(exitPrice)?exitPrice:null,bid,ask,ageMs,stale:ageMs>30000};
}

function pressurePnL(p){
  const live=pressureLiveMark(p);
  if(live.exitPrice==null) return {...live,pnl:null,pct:null};
  let pnl=null;
  if(p.execution==="ASK BUY") pnl=(live.exitPrice-p.price)*p.size*100;
  else if(p.execution==="BID SELL") pnl=(p.price-live.exitPrice)*p.size*100;
  if(pnl==null) return {...live,pnl:null,pct:null};
  const basis=Math.max(0.01,p.price*p.size*100);
  return {...live,pnl,pct:pnl/basis};
}

function mkPressureRow(p,allPressureRows=[]){
  const dir = p.direction || "UNCLEAR";
  const dirClass = dir.toLowerCase();
  const dirColor = dir==="BULLISH"?"#34d399":dir==="BEARISH"?"#f87171":"#fbbf24";
  const typeColor = p.side==="call"?"#34d399":"#f87171";
  const execColor = p.execution==="ASK BUY"?"#34d399":p.execution==="BID SELL"?"#f87171":"#fbbf24";
  const qualityColor = p.quality==="LIVE NBBO"?"#7a8ba8":p.quality==="ISO"?"#a78bfa":"#fbbf24";
  const live=pressurePnL(p);
  const pnlColor=live.pnl==null?"#7a8ba8":live.pnl>0?"#34d399":live.pnl<0?"#f87171":"#fbbf24";
  const pnlText=live.pnl==null?"—":`${live.pnl>=0?"+":""}${fD(live.pnl)} · ${live.pct>=0?"+":""}${(live.pct*100).toFixed(1)}%`;
  const markText=live.mark==null?"—":`$${live.mark.toFixed(2)}${live.stale?"*":""}`;
  const qualityText=live.stale && live.mark!=null ? `${p.quality} · MARK STALE` : p.quality;
  const inst=institutionalScore(p,allPressureRows,live);
  const d = document.createElement("div");
  d.className = `pressure-row ${dirClass}`;
  d.innerHTML = `
    <span style="color:#7a8ba8">${fTET(p.ts)}</span>
    <span style="color:${dirColor};font-weight:800">${dir}</span>
    <span style="color:${typeColor};font-weight:700">${p.side==="call"?"CALL":"PUT"}</span>
    <span style="color:#d8e6f5;font-weight:700">$${p.strike}</span>
    <span style="color:#d8e6f5">$${p.price.toFixed(2)}</span>
    <span style="color:#fbbf24;font-weight:800">${fD(p.prem)}</span>
    <span style="color:#d8e6f5">${fN(p.size)}</span>
    <span style="color:#7a8ba8">${p.bid!=null?"$"+p.bid.toFixed(2):"—"}</span>
    <span style="color:#7a8ba8">${p.ask!=null?"$"+p.ask.toFixed(2):"—"}</span>
    <span style="color:${live.stale?"#fbbf24":"#d8e6f5"};font-weight:700">${markText}</span>
    <span style="color:${execColor};font-size:9px;font-weight:700">${p.execution}</span>
    <span style="color:${pnlColor};font-size:9px;font-weight:800">${pnlText}</span>
    ${institutionalScoreHtml(inst)}
    <span style="color:${qualityColor};font-size:8px">${qualityText}</span>`;
  return d;
}

function renderPressureTape(force=false){
  const body = document.getElementById("pressure-body");
  const summary = document.getElementById("pressure-summary");
  if(!body || !summary) return;
  if(document.hidden && !force) return; // keep buffering data; redraw immediately on resume

  const cutoff = Date.now() - PRESSURE_WINDOW_MS;
  const rows = pressurePrints
    .filter(p => fTS(p.ts) >= cutoff && (pressureMinPremium===0 || p.prem>=pressureMinPremium))
    .sort((a,b) => b.ts-a.ts);
  const classified = rows.filter(p => p.direction==="BULLISH" || p.direction==="BEARISH");
  const bullPremium = classified.filter(p=>p.direction==="BULLISH").reduce((s,p)=>s+p.prem,0);
  const bearPremium = classified.filter(p=>p.direction==="BEARISH").reduce((s,p)=>s+p.prem,0);
  const total = bullPremium + bearPremium;
  const net = total ? (bullPremium-bearPremium)/total : 0;
  const bias = !total?"WAITING":net>.12?"BULLISH":net<-.12?"BEARISH":"BALANCED";
  const biasColor = bias==="BULLISH"?"#34d399":bias==="BEARISH"?"#f87171":bias==="BALANCED"?"#fbbf24":"#7a8ba8";
  const feed = massiveAlive && optionQuoteMap.size>0
    ? `<span style="color:#34d399">● LIVE NBBO</span>`
    : `<span style="color:#fbbf24">● QUOTES REQUIRED FOR DIRECTION</span>`;

  summary.innerHTML = `
    <span style="color:#7a8ba8">30M · ${pressureFilterLabel()} · ${rows.length} PRINT${rows.length===1?"":"S"}</span>
    <span style="color:#34d399;font-weight:700">BULL ${fD(bullPremium)}</span>
    <span style="color:#f87171;font-weight:700">BEAR ${fD(bearPremium)}</span>
    <span style="color:${biasColor};font-weight:800">${bias}${total?` · ${Math.abs(net*100).toFixed(0)}% NET`:""}</span>
    <span style="margin-left:auto">${feed}</span>`;

  body.innerHTML = "";
  if(!rows.length){
    body.innerHTML = `<div class="fempty">Waiting for individual ${pressureFilterLabel()} option trades in the subscribed strike range…<br><span style="font-size:9px">Direction requires Massive Options Advanced live quotes.</span></div>`;
    return;
  }
  const f = document.createDocumentFragment();
  rows.slice(0,PRESSURE_RENDER_MAX).forEach(p=>f.appendChild(mkPressureRow(p,rows)));
  body.appendChild(f);
  if(rows.length>PRESSURE_RENDER_MAX){
    const more=document.createElement("div");
    more.className="fempty";
    more.style.padding="12px";
    more.textContent=`Showing newest ${PRESSURE_RENDER_MAX} of ${rows.length} matching prints. All matching prints remain included in the 30-minute pressure totals.`;
    body.appendChild(more);
  }
}

function getGroupedTapeOrders(){
  // Streaming renders are already debounced. Rebuild as soon as a new print
  // arrives so a qualifying order does not wait on the older 750 ms cache.
  if(tapeGroupedDirty){
    tapeGroupedCache=reconstructTape(tapePrints);
    tapeGroupedCacheAt=Date.now();
    tapeGroupedDirty=false;
  }
  return tapeGroupedCache;
}
function tapeGroupedOrderKey(order,expiration=getSelectedExpiry()){
  const normalized=normalizeChartFlowOrder(order);
  if(normalized?.chartFlowId)return normalized.chartFlowId;
  const symbol=String(order?.sym||`${expiration}:${order?.side}:${Number(order?.strike)}`);
  const firstMs=Math.round(Number(order?.firstMs)||tapeTsMs(order?.ts));
  return `${expiration}|${symbol}|${String(order?.execution||"MID / UNCLEAR").toUpperCase()}|${firstMs}`;
}
function getRollingGroupedTapeOrders(){
  const cutoff=Date.now()-TAPE_RETENTION_MS,expiration=getSelectedExpiry(),orders=new Map();
  const current=getGroupedTapeOrders()
    .filter(order=>tapeTsMs(order?.ts)>=cutoff)
    .sort((a,b)=>tapeTsMs(b.ts)-tapeTsMs(a.ts));
  for(const order of current)orders.set(tapeGroupedOrderKey(order,expiration),order);

  // The raw WebSocket buffer is intentionally capped for performance. Merge
  // qualifying orders already captured by the chart archive back into the
  // Large Orders tape so the raw cap can never shorten the rolling 30 minutes.
  let recovered=0;
  for(const raw of chartFlowOrders){
    const order=normalizeChartFlowOrder(raw);
    if(!order||order.expiration!==expiration||Number(order.ts)<cutoff)continue;
    const key=tapeGroupedOrderKey(order,expiration);
    if(orders.has(key))continue;
    orders.set(key,order);recovered++;
  }
  tapeRecoveredArchiveCount=recovered;
  return[...orders.values()].sort((a,b)=>tapeTsMs(b.ts)-tapeTsMs(a.ts));
}
function getTapeSource(){
  if(tapeViewMode==="raw"){tapeRecoveredArchiveCount=0;return tapePrints;}
  return getRollingGroupedTapeOrders();
}

function buildExitIndex(orders){
  const byContract=new Map();
  for(const o of orders){
    const key=`${o.side}:${Number(o.strike)}`;
    if(!byContract.has(key)) byContract.set(key,[]);
    byContract.get(key).push(o);
  }
  for(const list of byContract.values()) list.sort((a,b)=>tapeTsMs(a.ts)-tapeTsMs(b.ts));
  return byContract;
}

function classifyTapeStatusFast(order, exitIndex){
  const live=tapeEstimatedPnL(order);
  const list=exitIndex.get(`${order.side}:${Number(order.strike)}`)||[];
  const tt=tapeTsMs(order.ts);
  let laterOpposite=false;
  for(let i=list.length-1;i>=0;i--){
    const other=list[i], ot=tapeTsMs(other.ts);
    if(ot<=tt) break;
    if(ot-tt>2*60*60*1000) continue;
    if(!order.execution||!other.execution||order.execution===other.execution) continue;
    const ratio=Number(other.size||0)/Math.max(1,Number(order.size||0));
    if(ratio>=0.5&&ratio<=1.5){laterOpposite=true;break;}
  }
  if(laterOpposite) return {key:"possible_exit",label:"POSSIBLE EXIT",color:"#fbbf24"};
  if(live.mark!=null&&live.stale) return {key:"stale",label:"STALE QUOTE",color:"#fbbf24"};
  if(live.pnl>0) return {key:"winner",label:"WINNER",color:"#34d399"};
  if(live.pnl<0) return {key:"loser",label:"LOSER",color:"#f87171"};
  return {key:"active",label:"ACTIVE",color:"#60a5fa"};
}

function renderFlowTape(){
  const removed=pruneTapePrints();
  if(removed) scheduleTapePersist();
  const source=getTapeSource();
  let arr=source;
  // Cheapest filters first. Premium filtering now happens before status/P&L work.
  if(tapePremiumMin>0) arr=arr.filter(p=>Number(p.prem||0)>=tapePremiumMin);
  if(ctFilter!=="all") arr=arr.filter(p=>p.side===ctFilter);
  if(sortField==="whale") arr=arr.filter(p=>Number(p.prem||0)>=500000);

  const exitIndex=buildExitIndex(source);
  if(tapeStatusFilter!=="all"){
    arr=arr.filter(p=>{
      p._status=classifyTapeStatusFast(p,exitIndex);
      return p._status.key===tapeStatusFilter;
    });
  }
  arr=[...arr];
  arr.sort((a,b)=>{
    if(sortField==="time"||sortField==="whale") return tapeTsMs(b.ts)-tapeTsMs(a.ts);
    if(sortField==="premium") return Number(b.prem||0)-Number(a.prem||0);
    if(sortField==="size") return Number(b.size||0)-Number(a.size||0);
    return tapeTsMs(b.ts)-tapeTsMs(a.ts);
  });

  const totalPages=Math.max(1,Math.ceil(arr.length/TAPE_RENDER_MAX));
  if(tapePage>=totalPages) tapePage=totalPages-1;
  if(tapePage<0) tapePage=0;
  const pageStart=tapePage*TAPE_RENDER_MAX;
  const pageEnd=Math.min(pageStart+TAPE_RENDER_MAX,arr.length);
  const visible=arr.slice(pageStart,pageEnd);
  for(const p of visible) if(!p._status) p._status=classifyTapeStatusFast(p,exitIndex);
  const el=document.getElementById("fbody");
  if(!el) return;
  el.replaceChildren();
  if(!arr.length){
    const msg=tapePrints.length===0
      ?"Waiting for first refresh…<br><span style='font-size:9px;color:var(--dim)'>Every raw print is captured before large-order reconstruction</span>"
      :"No orders match the current premium and status filters";
    el.innerHTML=`<div class="fempty">${msg}</div>`;
  }else{
    const f=document.createDocumentFragment();
    visible.forEach(p=>f.appendChild(mkTapeRow(p,[])));
    el.appendChild(f);
  }

  const pager=document.getElementById("tape-pager");
  const pageInfo=document.getElementById("tape-page-info");
  const newerBtn=document.getElementById("tape-newer-btn");
  const olderBtn=document.getElementById("tape-older-btn");
  const latestBtn=document.getElementById("tape-latest-btn");
  if(pager){
    pager.style.display=arr.length>TAPE_RENDER_MAX?"flex":"none";
    if(pageInfo) pageInfo.textContent=arr.length?`PAGE ${tapePage+1} OF ${totalPages} · ${pageStart+1}-${pageEnd} OF ${arr.length}`:"PAGE 1";
    if(newerBtn) newerBtn.disabled=tapePage===0;
    if(olderBtn) olderBtn.disabled=tapePage>=totalPages-1;
    if(latestBtn) latestBtn.style.display=tapePage===0?"none":"inline-block";
  }

  const rct=document.getElementById("rct");
  if(rct){
    let filteredContracts=0, filteredPremium=0, filteredNetDelta=0;
    for(const p of arr){
      const size=Math.max(0,Number(p.size||0));
      const prem=Math.max(0,Number(p.prem||0));
      filteredContracts+=size;
      filteredPremium+=prem;
      if(p.delta!=null && Number.isFinite(Number(p.delta))){
        const direction=p.execution==="ASK BUY"?1:p.execution==="BID SELL"?-1:0;
        filteredNetDelta+=Number(p.delta)*size*100*direction;
      }
    }
    const deltaText=`${filteredNetDelta>=0?"+":""}${fN(Math.round(filteredNetDelta))} Δ`;
    rct.textContent=`FILTERED · ${fN(arr.length)} orders · ${fN(filteredContracts)} contracts · ${fD(filteredPremium)} · ${deltaText}`;
    rct.title="Totals include only orders matching the active view, premium, contract-type, whale, and status filters. Pagination does not change these filtered totals.";
  }
  let whales=0,calls=0,puts=0;
  for(const p of source){
    if(Number(p.prem||0)>=500000) whales++;
    if(p.side==="call") calls++; else if(p.side==="put") puts++;
  }
  const wEl=document.getElementById("tape-whale-ct");
  if(wEl) wEl.textContent=whales?`🐋 ${whales} whale order${whales>1?"s":""}`:"";
  const rangeStr=wsRangeDollars===0?"ALL":`±$${wsRangeDollars}`;
  const premiumTag=tapePremiumMin>0?` · ≥ ${fD(tapePremiumMin)}`:" · all premiums";
  const recoveredTag=tapeRecoveredArchiveCount?` · ${tapeRecoveredArchiveCount} restored from 30m archive`:"";
  const wsTag=massiveAlive?` · ⚡ ${massiveTradeCount} ticks · ${massiveSubs.size} subs ${rangeStr}`:"";
  const modeTag=tapeViewMode==="grouped"?`${source.length} cached orders / ${tapePrints.length} raw`:`${tapePrints.length} raw prints`;
  const info=document.getElementById("tape-info");
  if(info) info.textContent=`rolling 30 min · ${modeTag}${recoveredTag} · ${arr.length} matching · ${calls}C ${puts}P${premiumTag}${wsTag} · EXIT PX/P&L use bid for ASK BUY and ask for BID SELL`;
}


function changeTapePage(delta){
  tapePage=Math.max(0,tapePage+Number(delta||0));
  renderFlowTape();
  document.getElementById("fbody")?.scrollTo({top:0,behavior:"smooth"});
}
function goToLatestTapePage(){
  tapePage=0;
  renderFlowTape();
  document.getElementById("fbody")?.scrollTo({top:0,behavior:"smooth"});
}
function resetTapePage(){ tapePage=0; }

class OptionsSwiftSeries{
  constructor(chart,type,options={}){this.chart=chart;this.type=type;this.options={...options};this.data=[];this.priceLines=[];}
  setData(rows){const old=this.data.length;this.data=(Array.isArray(rows)?rows:[]).filter(Boolean).map(row=>({...row})).sort((a,b)=>Number(a.time)-Number(b.time));this.chart._seriesChanged(this,old);}
  update(row){if(!row)return;const old=this.data.length,last=this.data[this.data.length-1];if(last&&Number(last.time)===Number(row.time))this.data[this.data.length-1]={...row};else if(!last||Number(row.time)>Number(last.time))this.data.push({...row});else{const i=this.data.findIndex(item=>Number(item.time)===Number(row.time));if(i>=0)this.data[i]={...row};else{this.data.push({...row});this.data.sort((a,b)=>Number(a.time)-Number(b.time));}}this.chart._seriesChanged(this,old);}
  applyOptions(options={}){Object.assign(this.options,options);this.chart.render();}
  priceToCoordinate(price){return this.chart.priceToCoordinate(Number(price));}
  createPriceLine(options={}){const line={...options};this.priceLines.push(line);this.chart._invalidateBounds();this.chart.render();return line;}
  removePriceLine(line){this.priceLines=this.priceLines.filter(item=>item!==line);this.chart._invalidateBounds();this.chart.render();}
}

class OptionsSwiftCanvasChart{
  constructor(container,options={}){
    this.container=container;this.options={...options};this.series=[];this.range=null;this.priceOffset=0;this.priceScaleFactor=1;this.boundsCache=null;this.rangeListeners=new Set();this.pointer=null;this.drag=null;this.editDrag=null;this.frame=null;this.drawings=[];this.drawingPoints=[];this.drawingTool="trend";this.magnetMode=true;this.extendTrend=true;this.drawingMode=false;this.selectedDrawing=null;this.hoverDrawing=null;
    this.canvas=document.createElement("canvas");this.canvas.className="os-chart-canvas";this.canvas.setAttribute("aria-label","Options Swift live SPY chart");container.replaceChildren(this.canvas);this.ctx=this.canvas.getContext("2d",{alpha:false});
    this.timeApi={fitContent:()=>this.fitContent(),getVisibleLogicalRange:()=>this.getVisibleLogicalRange(),setVisibleLogicalRange:r=>this.setVisibleLogicalRange(r),timeToCoordinate:t=>this.timeToCoordinate(t),subscribeVisibleLogicalRangeChange:fn=>this.rangeListeners.add(fn)};
    this.priceApi={applyOptions:()=>{}};
    this._bindInteractions();this.applyOptions({width:options.width||container.clientWidth,height:options.height||container.clientHeight});if(options.handleScroll!==false)window.addEventListener("keydown",e=>{const tag=String(document.activeElement?.tagName||"").toUpperCase();if(["INPUT","SELECT","TEXTAREA"].includes(tag))return;if((e.key==="Delete"||e.key==="Backspace")&&this.selectedDrawing){e.preventDefault();this.deleteDrawing(this.selectedDrawing);}else if(e.key==="Escape"){this.drawingPoints=[];this.selectedDrawing=null;globalThis.updateCustomDrawingControls?.();this.render();}});
  }
  addCandlestickSeries(options={}){const s=new OptionsSwiftSeries(this,"candles",options);this.series.push(s);return s;}
  addLineSeries(options={}){const s=new OptionsSwiftSeries(this,"line",options);this.series.push(s);return s;}
  addHistogramSeries(options={}){const s=new OptionsSwiftSeries(this,"histogram",options);this.series.push(s);return s;}
  timeScale(){return this.timeApi;}
  priceScale(){return this.priceApi;}
  applyOptions(options={}){this.options={...this.options,...options};const width=Math.max(1,Math.round(Number(options.width)||this.container.clientWidth||this.width||1)),height=Math.max(1,Math.round(Number(options.height)||this.container.clientHeight||this.height||1));this.resize(width,height);}
  resize(width,height){if(width===this.width&&height===this.height)return;this.width=width;this.height=height;const dpr=Math.max(1,Math.min(3,window.devicePixelRatio||1));this.dpr=dpr;this.canvas.style.width=`${width}px`;this.canvas.style.height=`${height}px`;this.canvas.width=Math.round(width*dpr);this.canvas.height=Math.round(height*dpr);this.render();}
  _timelineSeries(){return this.series.find(s=>s.type==="candles")||this.series.find(s=>s.data.length)||null;}
  _timeline(){return this._timelineSeries()?.data||[];}
  _invalidateBounds(){this.boundsCache=null;}
  _seriesChanged(series,oldLength){this._invalidateBounds();const timeline=this._timeline(),n=timeline.length;if(!this.range&&n)this.range={from:0,to:n-1};else if(series===this._timelineSeries()&&n>oldLength&&this.range&&this.range.to>=oldLength-1.5){const width=Math.max(1,this.range.to-this.range.from);this.range={from:Math.max(0,n-1-width),to:n-1};this._emitRange();}this.render();}
  _layout(){const timeVisible=this.options.timeScale?.visible!==false,rightVisible=this.options.rightPriceScale?.visible!==false;const left=8,right=rightVisible?68:8,top=14,bottom=timeVisible?28:7;return{left,right:this.width-right,top,bottom:this.height-bottom,width:Math.max(1,this.width-left-right),height:Math.max(1,this.height-top-bottom),timeVisible,rightVisible};}
  _clampRange(input){const n=this._timeline().length;if(!n)return{from:0,to:0};let from=Number(input?.from),to=Number(input?.to);if(!Number.isFinite(from)||!Number.isFinite(to)||to<from){from=0;to=n-1;}const minCount=Math.min(8,n),count=Math.min(n,Math.max(minCount,to-from+1)),edgeSpace=Math.max(3,Math.min(80,count*.3));from=Math.max(-edgeSpace,Math.min(n-count+edgeSpace,from));return{from,to:from+count-1};}
  getVisibleLogicalRange(){if(!this.range)this.range=this._clampRange({from:0,to:this._timeline().length-1});return{...this.range};}
  setVisibleLogicalRange(range,notify=false){this.range=this._clampRange(range);this._invalidateBounds();this.render();if(notify)this._emitRange();}
  fitContent(){this.range=this._clampRange({from:0,to:this._timeline().length-1});this.priceOffset=0;this.priceScaleFactor=1;this._invalidateBounds();this.render();this._emitRange();}
  _emitRange(){const range=this.getVisibleLogicalRange();for(const listener of this.rangeListeners){try{listener({...range});}catch(_){}}}
  _indexForTime(time){const data=this._timeline(),target=Number(time);let lo=0,hi=data.length-1;while(lo<=hi){const mid=(lo+hi)>>1,value=Number(data[mid].time);if(value===target)return mid;if(value<target)lo=mid+1;else hi=mid-1;}return Math.max(0,Math.min(data.length-1,lo));}
  _xForIndex(index){const l=this._layout(),r=this.getVisibleLogicalRange(),slots=Math.max(1,r.to-r.from+1);return l.left+(index-r.from+.5)*(l.width/slots);}
  timeToCoordinate(time){if(!this._timeline().length)return null;return this._xForIndex(this._indexForTime(time));}
  _visibleIndexes(){const r=this.getVisibleLogicalRange(),n=this._timeline().length;return{first:Math.max(0,Math.floor(r.from)),last:Math.min(n-1,Math.ceil(r.to))};}
  _priceBounds(){if(this.boundsCache)return this.boundsCache;const candle=this.series.find(s=>s.type==="candles"),{first,last}=this._visibleIndexes();let min=Infinity,max=-Infinity;if(candle){for(let i=first;i<=last;i++){const b=candle.data[i];if(!b)continue;min=Math.min(min,Number(b.low));max=Math.max(max,Number(b.high));}}
    for(const s of this.series.filter(item=>item.type==="line")){for(const p of s.data){const i=this._indexForTime(p.time);if(i<first||i>last)continue;const v=Number(p.value);if(Number.isFinite(v)){min=Math.min(min,v);max=Math.max(max,v);}}}
    for(const s of this.series)for(const line of s.priceLines){const v=Number(line.price);if(Number.isFinite(v)){min=Math.min(min,v);max=Math.max(max,v);}}
    if(!Number.isFinite(min)||!Number.isFinite(max)){min=0;max=1;}const pad=Math.max(.02,(max-min||Math.max(1,Math.abs(max)*.002))*.09),offset=Number(this.priceOffset)||0,factor=Math.max(.15,Math.min(8,Number(this.priceScaleFactor)||1)),center=(min+max)/2+offset,span=(max-min+pad*2)*factor;this.boundsCache={min:center-span/2,max:center+span/2};return this.boundsCache;}
  priceToCoordinate(price){const l=this._layout(),b=this._priceBounds(),value=Number(price);if(!Number.isFinite(value))return null;return l.top+(b.max-value)/(b.max-b.min)*l.height;}
  coordinateToPrice(y){const l=this._layout(),b=this._priceBounds();return b.max-((y-l.top)/l.height)*(b.max-b.min);}
  _pointFromCoordinates(x,y){const data=this._timeline(),r=this.getVisibleLogicalRange(),l=this._layout();if(!data.length||x<l.left||x>l.right||y<l.top||y>l.bottom)return null;const index=Math.max(0,Math.min(data.length-1,Math.round(r.from+((x-l.left)/l.width)*(r.to-r.from)))),bar=data[index],rawPrice=this.coordinateToPrice(y);let price=rawPrice,snappedTo=null;if(this.magnetMode&&bar){const choices=[["O",bar.open],["H",bar.high],["L",bar.low],["C",bar.close]].filter(([,value])=>Number.isFinite(Number(value)));choices.sort((a,b)=>Math.abs(Number(a[1])-rawPrice)-Math.abs(Number(b[1])-rawPrice));if(choices.length){snappedTo=choices[0][0];price=Number(choices[0][1]);}}return{time:Number(bar.time),price,index,snappedTo};}
  setDrawingMode(active){this.drawingMode=!!active;if(!active)this.drawingPoints=[];this.hoverDrawing=null;this.canvas.style.cursor=active?"cell":"crosshair";this.render();}
  setDrawingTool(tool){if(!["trend","ray","horizontal","channel"].includes(tool))return;this.drawingTool=tool;this.drawingPoints=[];this.render();}
  setMagnetMode(active){this.magnetMode=!!active;this.render();}
  setTrendExtension(active){this.extendTrend=!!active;for(const drawing of this.drawings)if(drawing.type==="trend")drawing.extend=this.extendTrend;this.render();}
  _drawingPointCount(){return this.drawingTool==="horizontal"?1:this.drawingTool==="channel"?3:2;}
  addDrawingPoint(point){if(!point)return;this.drawingPoints.push(point);if(this.drawingPoints.length>=this._drawingPointCount()){const drawing={type:this.drawingTool,points:this.drawingPoints.slice(0,this._drawingPointCount()),extend:this.drawingTool==="trend"&&this.extendTrend};this.drawings.push(drawing);this.selectedDrawing=drawing;this.drawingPoints=[];globalThis.updateCustomDrawingControls?.();}this.render();}
  deleteDrawing(drawing){const index=this.drawings.indexOf(drawing);if(index>=0)this.drawings.splice(index,1);if(this.selectedDrawing===drawing)this.selectedDrawing=null;if(this.hoverDrawing===drawing)this.hoverDrawing=null;globalThis.updateCustomDrawingControls?.();this.render();}
  clearDrawings(){this.drawings=[];this.drawingPoints=[];this.selectedDrawing=null;this.hoverDrawing=null;globalThis.updateCustomDrawingControls?.();this.render();}
  _drawingScreenPoint(point){return{x:this.timeToCoordinate(point.time),y:this.priceToCoordinate(point.price),source:point};}
  _drawingGeometry(drawing){const l=this._layout(),points=(drawing?.points||[]).map(point=>this._drawingScreenPoint(point)).filter(point=>Number.isFinite(point.x)&&Number.isFinite(point.y)),segments=[];if(!points.length)return{points,segments};const lineAt=(a,b,x)=>Math.abs(b.x-a.x)<.001?a.y:a.y+(b.y-a.y)*(x-a.x)/(b.x-a.x);if(drawing.type==="horizontal")segments.push([{x:l.left,y:points[0].y},{x:l.right,y:points[0].y}]);else if(points.length>=2&&drawing.type==="ray"){const [a,b]=points;if(Math.abs(b.x-a.x)<.001)segments.push([a,{x:a.x,y:b.y>=a.y?l.bottom:l.top}]);else{const edge=b.x>=a.x?l.right:l.left;segments.push([a,{x:edge,y:lineAt(a,b,edge)}]);}}else if(points.length>=2&&drawing.type==="trend"){const [a,b]=points;if(drawing.extend){if(Math.abs(b.x-a.x)<.001)segments.push([{x:a.x,y:l.top},{x:a.x,y:l.bottom}]);else segments.push([{x:l.left,y:lineAt(a,b,l.left)},{x:l.right,y:lineAt(a,b,l.right)}]);}else segments.push([a,b]);}else if(points.length>=3&&drawing.type==="channel"){const [a,b,c]=points;if(Math.abs(b.x-a.x)<.001){segments.push([{x:a.x,y:l.top},{x:a.x,y:l.bottom}],[{x:c.x,y:l.top},{x:c.x,y:l.bottom}],[{x:(a.x+c.x)/2,y:l.top},{x:(a.x+c.x)/2,y:l.bottom}]);}else{const baseLeft=lineAt(a,b,l.left),baseRight=lineAt(a,b,l.right),offset=c.y-lineAt(a,b,c.x);segments.push([{x:l.left,y:baseLeft},{x:l.right,y:baseRight}],[{x:l.left,y:baseLeft+offset},{x:l.right,y:baseRight+offset}],[{x:l.left,y:baseLeft+offset/2},{x:l.right,y:baseRight+offset/2}]);}}else if(points.length>=2)segments.push([points[0],points[1]]);return{points,segments};}
  _distanceToSegment(x,y,a,b){const dx=b.x-a.x,dy=b.y-a.y,length=dx*dx+dy*dy;if(!length)return Math.hypot(x-a.x,y-a.y);const t=Math.max(0,Math.min(1,((x-a.x)*dx+(y-a.y)*dy)/length)),px=a.x+t*dx,py=a.y+t*dy;return Math.hypot(x-px,y-py);}
  _findDrawingAt(x,y,tolerance=9){for(let i=this.drawings.length-1;i>=0;i--){const drawing=this.drawings[i],geometry=this._drawingGeometry(drawing);if(geometry.points.some(point=>Math.hypot(x-point.x,y-point.y)<=tolerance+3)||geometry.segments.some(([a,b])=>this._distanceToSegment(x,y,a,b)<=tolerance))return drawing;}return null;}
  _findAnchorAt(drawing,x,y,tolerance=10){const points=this._drawingGeometry(drawing).points;for(let i=0;i<points.length;i++)if(Math.hypot(x-points[i].x,y-points[i].y)<=tolerance)return i;return-1;}
  _bindInteractions(){
    const xy=e=>{const r=this.canvas.getBoundingClientRect();return{x:e.clientX-r.left,y:e.clientY-r.top};};
    this.canvas.addEventListener("wheel",e=>{if(this.options.handleScale===false)return;e.preventDefault();const data=this._timeline();if(data.length<2)return;const p=xy(e),l=this._layout(),range=this.getVisibleLogicalRange(),oldCount=range.to-range.from+1,wheelUnit=e.deltaMode===1?33:e.deltaMode===2?this.height:1,wheelDelta=Math.max(-240,Math.min(240,Number(e.deltaY||0)*wheelUnit));if(!wheelDelta)return;const newCount=Math.max(Math.min(8,data.length),Math.min(data.length,oldCount*Math.exp(wheelDelta*.0016))),anchor=Math.max(0,Math.min(1,(p.x-l.left)/l.width)),index=range.from+anchor*(oldCount-1);this.range=this._clampRange({from:index-anchor*(newCount-1),to:index+(1-anchor)*(newCount-1)});this._invalidateBounds();this.pointer=p;this.render();this._emitRange();},{passive:false});
    this.canvas.addEventListener("pointerdown",e=>{
      if(e.button!==0)return;const p=xy(e),l=this._layout();this.pointer=p;
      if(this.drawingMode){this.addDrawingPoint(this._pointFromCoordinates(p.x,p.y));return;}
      if(this.options.handleScroll===false)return;
      if(p.x>=l.left&&p.x<=l.right&&p.y>=l.top&&p.y<=l.bottom){const hit=this._findDrawingAt(p.x,p.y);if(hit){this.selectedDrawing=hit;globalThis.updateCustomDrawingControls?.();const anchorIndex=this._findAnchorAt(hit,p.x,p.y),bounds=this._priceBounds();this.editDrag={drawing:hit,action:anchorIndex>=0?"anchor":"move",anchorIndex,x:p.x,y:p.y,originalPoints:hit.points.map(point=>({...point})),priceSpan:bounds.max-bounds.min};this.canvas.style.cursor=anchorIndex>=0?"crosshair":"move";this.canvas.setPointerCapture?.(e.pointerId);this.render();return;}this.selectedDrawing=null;globalThis.updateCustomDrawingControls?.();}
      const bounds=this._priceBounds(),action=p.x>l.right?"price-scale":p.y>l.bottom?"time-scale":"pan";this.drag={x:p.x,y:p.y,action,range:this.getVisibleLogicalRange(),priceOffset:this.priceOffset,priceScaleFactor:this.priceScaleFactor,priceSpan:bounds.max-bounds.min,moved:false};this.canvas.style.cursor=action==="price-scale"?"ns-resize":action==="time-scale"?"ew-resize":"grabbing";this.canvas.setPointerCapture?.(e.pointerId);
    });
    this.canvas.addEventListener("pointermove",e=>{
      const p=xy(e);this.pointer=p;const l=this._layout();
      if(this.editDrag){const edit=this.editDrag;if(edit.action==="anchor"){const point=this._pointFromCoordinates(p.x,p.y);if(point)edit.drawing.points[edit.anchorIndex]=point;}else{const count=this.getVisibleLogicalRange().to-this.getVisibleLogicalRange().from+1,deltaBars=(p.x-edit.x)/(l.width/Math.max(1,count)),deltaPrice=-(p.y-edit.y)/l.height*edit.priceSpan,data=this._timeline();edit.drawing.points=edit.originalPoints.map(point=>{const index=Math.max(0,Math.min(data.length-1,Math.round(this._indexForTime(point.time)+deltaBars))),bar=data[index];return{...point,time:Number(bar?.time??point.time),price:Number(point.price)+deltaPrice,index,snappedTo:null};});}this.hoverDrawing=edit.drawing;this.canvas.style.cursor=edit.action==="anchor"?"crosshair":"move";this.render();return;}
      if(this.drag){const dx=p.x-this.drag.x,dy=p.y-this.drag.y,startCount=this.drag.range.to-this.drag.range.from+1;if(Math.abs(dx)>2||Math.abs(dy)>2)this.drag.moved=true;if(this.drag.moved&&this.drag.action==="pan"){const timeDelta=dx/(l.width/Math.max(1,startCount));this.range=this._clampRange({from:this.drag.range.from-timeDelta,to:this.drag.range.to-timeDelta});this.priceOffset=this.drag.priceOffset+(dy/l.height)*this.drag.priceSpan;}else if(this.drag.moved&&this.drag.action==="price-scale"){this.priceScaleFactor=Math.max(.15,Math.min(8,this.drag.priceScaleFactor*Math.exp(dy*.008)));}else if(this.drag.moved&&this.drag.action==="time-scale"){const anchor=Math.max(0,Math.min(1,(this.drag.x-l.left)/l.width)),anchorIndex=this.drag.range.from+anchor*(startCount-1),newCount=Math.max(Math.min(8,this._timeline().length),Math.min(this._timeline().length,startCount*Math.exp(-dx*.006)));this.range=this._clampRange({from:anchorIndex-anchor*(newCount-1),to:anchorIndex+(1-anchor)*(newCount-1)});}if(this.drag.moved){this._invalidateBounds();this._emitRange();}}
      else if(!this.drawingMode){const hit=p.x>=l.left&&p.x<=l.right&&p.y>=l.top&&p.y<=l.bottom?this._findDrawingAt(p.x,p.y):null;this.hoverDrawing=hit;if(hit)this.canvas.style.cursor=this._findAnchorAt(hit,p.x,p.y)>=0?"crosshair":"move";else this.canvas.style.cursor=p.x>l.right?"ns-resize":p.y>l.bottom?"ew-resize":"crosshair";}this.render();
    });
    const end=()=>{this.drag=null;this.editDrag=null;const p=this.pointer,l=this._layout();this.canvas.style.cursor=this.drawingMode?"cell":p?.x>l.right?"ns-resize":p?.y>l.bottom?"ew-resize":this.hoverDrawing?"move":"crosshair";};this.canvas.addEventListener("pointerup",end);this.canvas.addEventListener("pointercancel",end);this.canvas.addEventListener("pointerleave",()=>{if(!this.drag&&!this.editDrag){this.pointer=null;this.hoverDrawing=null;this.canvas.style.cursor=this.drawingMode?"cell":"crosshair";}this.render();});this.canvas.addEventListener("dblclick",()=>this.fitContent());
  }
  _lineDash(style){return style===2?[6,4]:style===3?[2,4]:style===1?[10,5]:[];}
  _drawGrid(ctx,l){ctx.save();ctx.strokeStyle=this.options.grid?.horzLines?.color||"#111b29";ctx.lineWidth=1;for(let i=0;i<=6;i++){const y=l.top+l.height*i/6;ctx.beginPath();ctx.moveTo(l.left,y+.5);ctx.lineTo(l.right,y+.5);ctx.stroke();}ctx.strokeStyle=this.options.grid?.vertLines?.color||"#111b29";for(let i=0;i<=8;i++){const x=l.left+l.width*i/8;ctx.beginPath();ctx.moveTo(x+.5,l.top);ctx.lineTo(x+.5,l.bottom);ctx.stroke();}ctx.restore();}
  _drawHistogram(ctx,series,l,overlay=false){const {first,last}=this._visibleIndexes();let max=0;for(const p of series.data){const i=this._indexForTime(p.time);if(i>=first&&i<=last)max=Math.max(max,Number(p.value)||0);}if(!max)return;const range=this.getVisibleLogicalRange(),step=l.width/Math.max(1,range.to-range.from+1),base=l.bottom,height=overlay?l.height*.22:l.height;for(const p of series.data){const i=this._indexForTime(p.time);if(i<first||i>last)continue;const value=Math.max(0,Number(p.value)||0),h=Math.max(1,value/max*height),x=this._xForIndex(i),w=Math.max(1,Math.min(18,step*.72));ctx.fillStyle=p.color||series.options.color||"rgba(56,189,248,.45)";ctx.fillRect(x-w/2,base-h,w,h);}}
  _drawCandles(ctx,series,l){const {first,last}=this._visibleIndexes(),range=this.getVisibleLogicalRange(),step=l.width/Math.max(1,range.to-range.from+1),bodyW=Math.max(1,Math.min(18,step*.68));for(let i=first;i<=last;i++){const b=series.data[i];if(!b)continue;const x=this._xForIndex(i),openY=this.priceToCoordinate(b.open),closeY=this.priceToCoordinate(b.close),highY=this.priceToCoordinate(b.high),lowY=this.priceToCoordinate(b.low),up=Number(b.close)>=Number(b.open),color=up?(series.options.upColor||"#26a69a"):(series.options.downColor||"#ef5350");ctx.strokeStyle=color;ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(x,highY);ctx.lineTo(x,lowY);ctx.stroke();ctx.fillStyle=color;const top=Math.min(openY,closeY),height=Math.max(1,Math.abs(closeY-openY));ctx.fillRect(x-bodyW/2,top,bodyW,height);}
    const lastBar=series.data[series.data.length-1];if(lastBar&&series.options.priceLineVisible!==false){const y=this.priceToCoordinate(lastBar.close);if(Number.isFinite(y)&&y>=l.top&&y<=l.bottom){ctx.save();ctx.strokeStyle=Number(lastBar.close)>=Number(lastBar.open)?"rgba(38,166,154,.65)":"rgba(239,83,80,.65)";ctx.setLineDash([4,4]);ctx.beginPath();ctx.moveTo(l.left,y);ctx.lineTo(l.right,y);ctx.stroke();ctx.restore();this._axisTag(ctx,l,y,Number(lastBar.close).toFixed(2),Number(lastBar.close)>=Number(lastBar.open)?"#16877e":"#b93838");}}}
  _drawLineSeries(ctx,series,l){if(!series.data.length)return;ctx.save();ctx.strokeStyle=series.options.color||"#38bdf8";ctx.lineWidth=Math.max(1,Number(series.options.lineWidth)||1);ctx.setLineDash(this._lineDash(series.options.lineStyle));ctx.beginPath();let started=false;for(const p of series.data){const i=this._indexForTime(p.time),range=this.getVisibleLogicalRange();if(i<range.from-1||i>range.to+1)continue;const x=this._xForIndex(i),y=this.priceToCoordinate(p.value);if(!Number.isFinite(x)||!Number.isFinite(y))continue;if(!started){ctx.moveTo(x,y);started=true;}else ctx.lineTo(x,y);}if(started)ctx.stroke();ctx.restore();}
  _drawPriceLines(ctx,l){for(const series of this.series)for(const line of series.priceLines){const y=this.priceToCoordinate(line.price);if(!Number.isFinite(y)||y<l.top||y>l.bottom)continue;ctx.save();ctx.strokeStyle=line.color||"#38bdf8";ctx.lineWidth=Math.max(1,Number(line.lineWidth)||1);ctx.setLineDash(this._lineDash(line.lineStyle));ctx.beginPath();ctx.moveTo(l.left,y);ctx.lineTo(l.right,y);ctx.stroke();ctx.setLineDash([]);ctx.font="700 9px 'Courier New',monospace";const title=String(line.title||"");if(title){const w=ctx.measureText(title).width+8;ctx.fillStyle="rgba(7,11,18,.9)";ctx.fillRect(Math.max(l.left,l.right-w),y-9,w,15);ctx.fillStyle=line.color||"#38bdf8";ctx.fillText(title,Math.max(l.left+4,l.right-w+4),y+2);}ctx.restore();}}
  _axisTag(ctx,l,y,text,color){ctx.save();ctx.font="700 10px 'Courier New',monospace";const w=Math.max(48,ctx.measureText(text).width+10);ctx.fillStyle=color;ctx.fillRect(l.right,y-9,w,18);ctx.fillStyle="#fff";ctx.fillText(text,l.right+5,y+4);ctx.restore();}
  _drawAxes(ctx,l){const b=this._priceBounds();ctx.save();ctx.font="10px 'Courier New',monospace";ctx.fillStyle="#91a7bb";ctx.strokeStyle=this.options.rightPriceScale?.borderColor||"#223149";ctx.beginPath();ctx.moveTo(l.right+.5,l.top);ctx.lineTo(l.right+.5,l.bottom);ctx.stroke();if(l.rightVisible){for(let i=0;i<=6;i++){const y=l.top+l.height*i/6,value=b.max-(b.max-b.min)*i/6;ctx.fillText(value.toFixed(b.max-b.min<10?2:1),l.right+6,y+3);}}
    if(l.timeVisible){ctx.beginPath();ctx.moveTo(l.left,l.bottom+.5);ctx.lineTo(l.right,l.bottom+.5);ctx.stroke();const data=this._timeline(),r=this.getVisibleLogicalRange();for(let i=0;i<=7;i++){const index=Math.max(0,Math.min(data.length-1,Math.round(r.from+(r.to-r.from)*i/7))),bar=data[index];if(!bar)continue;const label=formatMarketTime(chartTimeDate(bar.time),false,false),x=this._xForIndex(index),w=ctx.measureText(label).width;ctx.fillText(label,Math.max(l.left,Math.min(l.right-w,x-w/2)),l.bottom+18);}}ctx.restore();}
  _drawDrawings(ctx){
    const l=this._layout(),all=[...this.drawings];
    if(this.drawingMode&&this.pointer){
      const hover=this._pointFromCoordinates(this.pointer.x,this.pointer.y);
      if(hover&&(this.drawingTool==="horizontal"||this.drawingPoints.length))all.push({type:this.drawingTool,points:this.drawingTool==="horizontal"?[hover]:[...this.drawingPoints,hover],extend:this.drawingTool==="trend"&&this.extendTrend,preview:true});
    }
    const screenPoint=point=>({x:this.timeToCoordinate(point.time),y:this.priceToCoordinate(point.price),source:point});
    const lineAt=(a,b,x)=>Math.abs(b.x-a.x)<.001?a.y:a.y+(b.y-a.y)*(x-a.x)/(b.x-a.x);
    const stroke=(a,b)=>{ctx.beginPath();ctx.moveTo(a.x,a.y);ctx.lineTo(b.x,b.y);ctx.stroke();};
    ctx.save();ctx.beginPath();ctx.rect(l.left,l.top,l.width,l.height);ctx.clip();ctx.lineWidth=2;
    for(const drawing of all){
      const points=(drawing.points||[]).map(screenPoint).filter(point=>Number.isFinite(point.x)&&Number.isFinite(point.y));
      if(!points.length)continue;
      const color=drawing.type==="channel"?"#22d3ee":drawing.type==="horizontal"?"#fbbf24":"#60a5fa",selected=drawing===this.selectedDrawing,hovered=drawing===this.hoverDrawing,drawColor=selected?"#e2e8f0":hovered?"#93c5fd":color;
      ctx.globalAlpha=drawing.preview?.62:1;ctx.strokeStyle=drawColor;ctx.fillStyle=drawColor;ctx.lineWidth=selected||hovered?3:2;ctx.setLineDash(drawing.preview?[6,4]:[]);
      if(drawing.type==="horizontal"){
        stroke({x:l.left,y:points[0].y},{x:l.right,y:points[0].y});
      }else if(points.length>=2&&drawing.type==="ray"){
        const [a,b]=points;if(Math.abs(b.x-a.x)<.001){stroke(a,{x:a.x,y:b.y>=a.y?l.bottom:l.top});}else{const edge=b.x>=a.x?l.right:l.left,target={x:edge,y:lineAt(a,b,edge)};stroke(a,target);}
      }else if(points.length>=2&&drawing.type==="trend"){
        const [a,b]=points;if(drawing.extend){if(Math.abs(b.x-a.x)<.001)stroke({x:a.x,y:l.top},{x:a.x,y:l.bottom});else stroke({x:l.left,y:lineAt(a,b,l.left)},{x:l.right,y:lineAt(a,b,l.right)});}else stroke(a,b);
      }else if(drawing.type==="channel"&&points.length>=3){
        const [a,b,c]=points;if(Math.abs(b.x-a.x)<.001){const x1=a.x,x2=c.x;ctx.save();ctx.globalAlpha=drawing.preview?.08:.12;ctx.fillStyle="#22d3ee";ctx.fillRect(Math.min(x1,x2),l.top,Math.abs(x2-x1),l.height);ctx.restore();ctx.globalAlpha=drawing.preview?.62:1;ctx.strokeStyle=drawColor;stroke({x:x1,y:l.top},{x:x1,y:l.bottom});stroke({x:x2,y:l.top},{x:x2,y:l.bottom});ctx.setLineDash([3,4]);stroke({x:(x1+x2)/2,y:l.top},{x:(x1+x2)/2,y:l.bottom});}else{const baseLeft=lineAt(a,b,l.left),baseRight=lineAt(a,b,l.right),offset=c.y-lineAt(a,b,c.x),otherLeft=baseLeft+offset,otherRight=baseRight+offset;ctx.save();ctx.globalAlpha=drawing.preview?.08:.12;ctx.fillStyle="#22d3ee";ctx.beginPath();ctx.moveTo(l.left,baseLeft);ctx.lineTo(l.right,baseRight);ctx.lineTo(l.right,otherRight);ctx.lineTo(l.left,otherLeft);ctx.closePath();ctx.fill();ctx.restore();ctx.globalAlpha=drawing.preview?.62:1;ctx.strokeStyle=drawColor;ctx.setLineDash(drawing.preview?[6,4]:[]);stroke({x:l.left,y:baseLeft},{x:l.right,y:baseRight});stroke({x:l.left,y:otherLeft},{x:l.right,y:otherRight});ctx.setLineDash([3,4]);stroke({x:l.left,y:baseLeft+offset/2},{x:l.right,y:baseRight+offset/2});}
      }else if(points.length>=2){stroke(points[0],points[1]);}
      ctx.setLineDash([]);
      if(drawing.preview||selected)for(const point of points){ctx.beginPath();ctx.arc(point.x,point.y,point.source.snappedTo?5:4,0,Math.PI*2);ctx.fillStyle=point.source.snappedTo?"#fbbf24":drawColor;ctx.fill();ctx.strokeStyle="#07111d";ctx.lineWidth=1;ctx.stroke();if(point.source.snappedTo&&drawing.preview){ctx.font="800 9px 'Courier New',monospace";ctx.fillText(point.source.snappedTo,point.x+6,point.y-6);}}
    }
    ctx.restore();
  }
  _drawCrosshair(ctx,l){if(!this.pointer||this.drag||this.editDrag)return;const {x,y}=this.pointer;if(x<l.left||x>l.right||y<l.top||y>l.bottom)return;ctx.save();ctx.strokeStyle="rgba(159,180,200,.55)";ctx.setLineDash([4,4]);ctx.beginPath();ctx.moveTo(x,l.top);ctx.lineTo(x,l.bottom);ctx.moveTo(l.left,y);ctx.lineTo(l.right,y);ctx.stroke();ctx.setLineDash([]);if(l.rightVisible)this._axisTag(ctx,l,y,this.coordinateToPrice(y).toFixed(2),"#374b63");const data=this._timeline(),r=this.getVisibleLogicalRange(),index=Math.max(0,Math.min(data.length-1,Math.round(r.from+((x-l.left)/l.width)*(r.to-r.from)))),bar=this.series.find(s=>s.type==="candles")?.data[index];if(bar){const up=Number(bar.close)>=Number(bar.open),hoverTime=formatChartHoverTime(bar.time),ohlc=`${hoverTime}  O ${Number(bar.open).toFixed(2)}  H ${Number(bar.high).toFixed(2)}  L ${Number(bar.low).toFixed(2)}  C ${Number(bar.close).toFixed(2)}`;ctx.font="700 10px 'Courier New',monospace";const infoWidth=Math.min(l.width-10,Math.max(318,ctx.measureText(ohlc).width+18));ctx.fillStyle="rgba(7,11,18,.9)";ctx.fillRect(l.left+5,l.top+5,infoWidth,19);ctx.fillStyle=up?"#34d399":"#f87171";ctx.fillText(ohlc,l.left+10,l.top+18,Math.max(10,infoWidth-10));if(l.timeVisible){ctx.font="800 10px 'Courier New',monospace";const tagWidth=Math.min(l.width,ctx.measureText(hoverTime).width+16),tagHeight=20,tagLeft=Math.max(l.left,Math.min(l.right-tagWidth,x-tagWidth/2)),tagTop=l.bottom+3;ctx.fillStyle="#374b63";ctx.fillRect(tagLeft,tagTop,tagWidth,tagHeight);ctx.strokeStyle="#66809b";ctx.strokeRect(tagLeft+.5,tagTop+.5,tagWidth-1,tagHeight-1);ctx.fillStyle="#f2f7fb";ctx.textAlign="center";ctx.textBaseline="middle";ctx.fillText(hoverTime,tagLeft+tagWidth/2,tagTop+tagHeight/2);ctx.textAlign="left";ctx.textBaseline="alphabetic";}}ctx.restore();}
  render(){if(this.frame!=null)return;const raf=globalThis.requestAnimationFrame||((fn)=>setTimeout(fn,16));this.frame=raf(()=>{this.frame=null;this._renderNow();});}
  _renderNow(){if(!this.ctx||!this.width||!this.height)return;const ctx=this.ctx,l=this._layout();ctx.setTransform(this.dpr,0,0,this.dpr,0,0);ctx.fillStyle=this.options.layout?.background?.color||"#070b12";ctx.fillRect(0,0,this.width,this.height);this._drawGrid(ctx,l);const candles=this.series.find(s=>s.type==="candles"),hist=this.series.filter(s=>s.type==="histogram");for(const s of hist.filter(s=>s.options.priceScaleId==="flow-volume"))this._drawHistogram(ctx,s,l,true);if(candles)this._drawCandles(ctx,candles,l);for(const s of this.series.filter(s=>s.type==="line"))this._drawLineSeries(ctx,s,l);if(!candles)for(const s of hist.filter(s=>s.options.priceScaleId!=="flow-volume"))this._drawHistogram(ctx,s,l,false);this._drawPriceLines(ctx,l);this._drawDrawings(ctx);this._drawAxes(ctx,l);this._drawCrosshair(ctx,l);if(!this._timeline().length){ctx.fillStyle="#647a91";ctx.font="700 12px 'Courier New',monospace";ctx.fillText("Waiting for Massive candle data…",18,38);}}
}

function initTradingChart(){
  if(tvChart) return;
  const main=document.getElementById("tv-main-chart"),vol=document.getElementById("tv-volume-chart");
  if(!main||!vol) return;
  const common={layout:{background:{color:"#070b12"},textColor:"#9fb4c8"},grid:{vertLines:{color:"#111b29"},horzLines:{color:"#111b29"}},rightPriceScale:{visible:true,borderColor:"#223149"},timeScale:{visible:true},handleScroll:true,handleScale:true};
  tvChart=new OptionsSwiftCanvasChart(main,{...common,width:main.clientWidth,height:main.clientHeight});
  tvFlowVolume=tvChart.addHistogramSeries({priceScaleId:"flow-volume",title:"$200K+ FLOW"});
  tvCandles=tvChart.addCandlestickSeries({upColor:"#26a69a",downColor:"#ef5350",priceLineVisible:true,lastValueVisible:true});
  tvVwap=tvChart.addLineSeries({color:tvColors.vwap,lineWidth:2,title:"VWAP"});
  tvEma7=tvChart.addLineSeries({color:tvColors.ema7,lineWidth:2,title:"EMA 7"});
  tvEma9=tvChart.addLineSeries({color:tvColors.ema9,lineWidth:2,title:"EMA 9"});
  tvEma21=tvChart.addLineSeries({color:tvColors.ema21,lineWidth:2,title:"EMA 21"});
  tvEma200=tvChart.addLineSeries({color:tvColors.ema200,lineWidth:2,title:"EMA 200"});
  tvBbUpper=tvChart.addLineSeries({color:tvColors.bb,lineWidth:1,lineStyle:2,title:"BB Upper"});
  tvBbMiddle=tvChart.addLineSeries({color:tvColors.bb,lineWidth:1,lineStyle:3,title:"BB Basis"});
  tvBbLower=tvChart.addLineSeries({color:tvColors.bb,lineWidth:1,lineStyle:2,title:"BB Lower"});
  tvVolumeChart=new OptionsSwiftCanvasChart(vol,{...common,width:vol.clientWidth,height:vol.clientHeight,rightPriceScale:{visible:false},timeScale:{visible:false},handleScroll:false,handleScale:false});
  tvVolume=tvVolumeChart.addHistogramSeries({priceScaleId:"volume"});
  tvChart.timeScale().subscribeVisibleLogicalRangeChange(r=>{if(!r)return;tvVolumeChart.timeScale().setVisibleLogicalRange(r);scheduleFlowCandleLabels();});
  tvResizeObserver=new ResizeObserver(()=>{tvChart?.applyOptions({width:main.clientWidth,height:main.clientHeight});tvVolumeChart?.applyOptions({width:vol.clientWidth,height:vol.clientHeight});scheduleFlowCandleLabels();});
  tvResizeObserver.observe(main);tvResizeObserver.observe(vol);syncTradingChartModeUI();updateCustomDrawingControls();
}
const CUSTOM_DRAW_LABELS={trend:"TREND",ray:"RAY",horizontal:"HORIZONTAL",channel:"CHANNEL"};
function customDrawInstruction(tool=tvChart?.drawingTool){return tool==="horizontal"?"click a price":tool==="channel"?"click 3 points: baseline start, baseline end, channel width":"click 2 points";}
function updateCustomDrawingControls(){if(!tvChart)return;const tool=document.getElementById("os-draw-tool"),draw=document.getElementById("os-draw-line-btn"),extend=document.getElementById("os-draw-extend-btn"),magnet=document.getElementById("os-magnet-btn"),eraser=document.getElementById("os-eraser-btn");if(tool)tool.value=tvChart.drawingTool;if(draw){draw.classList.toggle("on",tvChart.drawingMode);draw.textContent=tvChart.drawingMode?`Draw: ${CUSTOM_DRAW_LABELS[tvChart.drawingTool]}`:"Draw: Off";}if(extend){extend.classList.toggle("on",tvChart.extendTrend);extend.textContent=`Extend: ${tvChart.extendTrend?"On":"Off"}`;}if(magnet){magnet.classList.toggle("on",tvChart.magnetMode);magnet.textContent=`Magnet: ${tvChart.magnetMode?"On":"Off"}`;}if(eraser){const ready=!!tvChart.selectedDrawing;eraser.classList.toggle("on",ready);eraser.disabled=!ready;eraser.textContent="Erase Selected";}}
function setCustomDrawTool(value){if(!tvChart)return;tvChart.setDrawingTool(value);updateCustomDrawingControls();const st=document.getElementById("tv-chart-status");if(st&&tvChart.drawingMode)st.textContent=`DRAW ${CUSTOM_DRAW_LABELS[tvChart.drawingTool]} · ${customDrawInstruction()}`;}
function toggleCustomDrawLine(){if(!tvChart)return;tvChart.setDrawingMode(!tvChart.drawingMode);updateCustomDrawingControls();const st=document.getElementById("tv-chart-status");if(st&&tvChart.drawingMode)st.textContent=`DRAW ${CUSTOM_DRAW_LABELS[tvChart.drawingTool]} · ${customDrawInstruction()} · magnet ${tvChart.magnetMode?"ON":"OFF"}`;else updateTradingChartStatus();}
function toggleCustomTrendExtension(){if(!tvChart)return;tvChart.setTrendExtension(!tvChart.extendTrend);updateCustomDrawingControls();}
function toggleCustomMagnet(){if(!tvChart)return;tvChart.setMagnetMode(!tvChart.magnetMode);updateCustomDrawingControls();const st=document.getElementById("tv-chart-status");if(st&&tvChart.drawingMode)st.textContent=`DRAW ${CUSTOM_DRAW_LABELS[tvChart.drawingTool]} · ${customDrawInstruction()} · magnet ${tvChart.magnetMode?"ON":"OFF"}`;}
function eraseSelectedDrawing(){if(!tvChart?.selectedDrawing)return;tvChart.deleteDrawing(tvChart.selectedDrawing);updateCustomDrawingControls();const st=document.getElementById("tv-chart-status");if(st)st.textContent="SELECTED DRAWING ERASED · all other drawings were kept";}
function clearCustomDrawings(){tvChart?.clearDrawings();}
function chartDateET(d=new Date()){return new Intl.DateTimeFormat("en-CA",{timeZone:"America/New_York",year:"numeric",month:"2-digit",day:"2-digit"}).format(d);}
function chartStartDate(){const d=new Date();d.setDate(d.getDate()-(tvTimeframe>=30?20:tvTimeframe>=15?10:5));return chartDateET(d);}
function aggregateBars(rows,mult){
  if(mult===1)return rows;
  const out=[], buckets=new Map();
  rows.forEach(r=>{const span=mult*60, key=Math.floor(r.time/span)*span;let b=buckets.get(key);if(!b){b={time:key,open:r.open,high:r.high,low:r.low,close:r.close,volume:r.volume||0,vwapNumer:(r.vwap??r.close)*(r.volume||0)};buckets.set(key,b);out.push(b);}else{b.high=Math.max(b.high,r.high);b.low=Math.min(b.low,r.low);b.close=r.close;b.volume+=(r.volume||0);b.vwapNumer+=(r.vwap??r.close)*(r.volume||0);}});
  return out.map(b=>({...b,vwap:b.volume?b.vwapNumer/b.volume:b.close}));
}
function setChartFlowStorageStatus(text,color="#9fb4c8"){
  const el=document.getElementById("tv-flow-storage-status");
  if(el){el.textContent=text;el.style.color=color;}
}
function openChartFlowDb(){
  if(chartFlowDbPromise)return chartFlowDbPromise;
  chartFlowDbPromise=new Promise((resolve,reject)=>{
    if(!globalThis.indexedDB){reject(new Error("IndexedDB unavailable"));return;}
    const request=indexedDB.open(CHART_FLOW_DB_NAME,1);
    request.onupgradeneeded=()=>{const db=request.result;if(!db.objectStoreNames.contains(CHART_FLOW_DB_STORE))db.createObjectStore(CHART_FLOW_DB_STORE,{keyPath:"chartFlowId"});};
    request.onsuccess=()=>resolve(request.result);
    request.onerror=()=>reject(request.error||new Error("Unable to open flow history"));
  });
  return chartFlowDbPromise;
}
function chartFlowDirection(order){
  if(order?.direction==="BULLISH"||order?.direction==="BEARISH")return order.direction;
  const execution=String(order?.execution||"").toUpperCase();
  if(execution==="ASK BUY")return order.side==="call"?"BULLISH":"BEARISH";
  if(execution==="BID SELL")return order.side==="call"?"BEARISH":"BULLISH";
  return "UNCLEAR";
}
function normalizeChartFlowOrder(order){
  if(!order||(order.side!=="call"&&order.side!=="put"))return null;
  const size=Math.max(0,Number(order.size||0));
  const premium=Math.max(0,Number(order.prem??(Number(order.price||0)*size*100)));
  const tsMs=tapeTsMs(order.ts),firstMs=Number(order.firstMs)||tsMs;
  if(!size||premium<CANDLE_FLOW_MIN_PREMIUM||!Number.isFinite(tsMs)||tsMs<=0)return null;
  const parsed=order.sym?parseOCC(order.sym):null;
  const expiration=isValidExpiry(order.expiration)?order.expiration:(parsed?.expiration||getSelectedExpiry());
  const execution=String(order.execution||"MID / UNCLEAR").toUpperCase();
  const symbol=String(order.sym||`${expiration}:${order.side}:${Number(order.strike)}`);
  const chartFlowId=String(order.chartFlowId||`${expiration}|${symbol}|${execution}|${Math.round(firstMs)}`).slice(0,240);
  return{chartFlowId,expiration,sym:order.sym||"",ts:tsMs,firstMs,side:order.side,strike:Number(order.strike),price:Number(order.price||0),size,prem:premium,printCount:Math.max(1,Number(order.printCount||1)),execution,direction:chartFlowDirection(order),orderType:String(order.orderType||"ORDER"),capturedAt:Number(order.capturedAt)||Date.now()};
}
function mergeChartFlowOrders(records=[]){
  const map=new Map(chartFlowOrders.map(order=>[order.chartFlowId,order]));
  for(const raw of records){
    const order=normalizeChartFlowOrder(raw);if(!order)continue;
    const previous=map.get(order.chartFlowId);
    if(!previous||order.capturedAt>=Number(previous.capturedAt||0))map.set(order.chartFlowId,order);
  }
  const cutoff=Date.now()-CHART_FLOW_RETENTION_MS;
  chartFlowOrders=[...map.values()].filter(order=>Number(order.ts)>=cutoff).sort((a,b)=>Number(b.ts)-Number(a.ts)).slice(0,CHART_FLOW_MAX);
}
function currentQualifyingChartFlowOrders(){return getGroupedTapeOrders().map(normalizeChartFlowOrder).filter(Boolean);}
function getChartFlowOrders(expiration=getSelectedExpiry()){
  const map=new Map();
  for(const order of chartFlowOrders)if(order.expiration===expiration)map.set(order.chartFlowId,order);
  for(const order of currentQualifyingChartFlowOrders())if(order.expiration===expiration)map.set(order.chartFlowId,order);
  return[...map.values()].sort((a,b)=>Number(b.ts)-Number(a.ts));
}
function loadChartFlowFallback(){
  try{const rows=JSON.parse(localStorage.getItem(CHART_FLOW_FALLBACK_KEY)||"[]");return Array.isArray(rows)?rows:[];}catch(_){return[];}
}
async function initChartFlowArchive(){
  if(CHART_WINDOW_MODE)return;
  let rows=[],usedFallback=false;
  try{
    const db=await openChartFlowDb();
    rows=await new Promise((resolve,reject)=>{const tx=db.transaction(CHART_FLOW_DB_STORE,"readonly"),request=tx.objectStore(CHART_FLOW_DB_STORE).getAll();request.onsuccess=()=>resolve(request.result||[]);request.onerror=()=>reject(request.error);});
  }catch(_){rows=loadChartFlowFallback();usedFallback=true;}
  mergeChartFlowOrders(rows);
  chartFlowArchiveLoaded=true;
  setChartFlowStorageStatus(`● ${chartFlowOrders.length.toLocaleString()} stored $200K+ order${chartFlowOrders.length===1?"":"s"} · 30-day history${usedFallback?" · fallback storage":""}`,"#34d399");
  scheduleFlowCandleLabels();
  refreshFlowVolumeSeries();
  scheduleChartFlowArchive();
}
async function persistChartFlowArchive(){
  mergeChartFlowOrders(currentQualifyingChartFlowOrders());
  try{
    const db=await openChartFlowDb();
    await new Promise((resolve,reject)=>{
      const tx=db.transaction(CHART_FLOW_DB_STORE,"readwrite"),store=tx.objectStore(CHART_FLOW_DB_STORE);
      store.clear();for(const order of chartFlowOrders)store.put(order);
      tx.oncomplete=resolve;tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error||new Error("Flow history save aborted"));
    });
    setChartFlowStorageStatus(`● ${chartFlowOrders.length.toLocaleString()} stored $200K+ order${chartFlowOrders.length===1?"":"s"} · 30-day history`,"#34d399");
  }catch(_){
    try{
      const fallback=chartFlowOrders.slice(0,750);localStorage.setItem(CHART_FLOW_FALLBACK_KEY,JSON.stringify(fallback));
      setChartFlowStorageStatus(`● ${fallback.length.toLocaleString()} stored $200K+ orders · fallback storage`,"#fbbf24");
    }catch(__){setChartFlowStorageStatus("● FLOW HISTORY STORAGE FULL · live chart only","#f87171");}
  }
}
function scheduleChartFlowArchive(){
  if(CHART_WINDOW_MODE||chartFlowArchiveTimer)return;
  chartFlowArchiveTimer=setTimeout(async()=>{chartFlowArchiveTimer=null;await persistChartFlowArchive();scheduleFlowCandleLabels();refreshFlowVolumeSeries();},1200);
}
function buildFlowTapeVolumeData(){
  const validTimes=new Set(tvBars.map(b=>b.time)),buckets=new Map();
  const span=tvTimeframe*60;
  let callPremiumTotal=0,putPremiumTotal=0,bullPremiumTotal=0,bearPremiumTotal=0,unclearPremiumTotal=0,callContractsTotal=0,putContractsTotal=0,orderCount=0,printCount=0;
  for(const order of getChartFlowOrders()){
    if(order?.side!=="call"&&order?.side!=="put")continue;
    const size=Math.max(0,Number(order.size||0));
    const premium=Math.max(0,Number(order.prem??(Number(order.price||0)*size*100)));
    const seconds=Math.floor(tapeTsMs(order.ts)/1000);
    if(!size||premium<chartFlowMinPremium||!Number.isFinite(seconds))continue;
    const key=Math.floor(seconds/span)*span;
    if(!validTimes.has(key))continue;
    let bucket=buckets.get(key);
    if(!bucket){bucket={callPremium:0,putPremium:0,bullPremium:0,bearPremium:0,unclearPremium:0,askBuyPremium:0,bidSellPremium:0,callContracts:0,putContracts:0,orders:0,prints:0};buckets.set(key,bucket);}
    if(order.side==="call"){
      bucket.callPremium+=premium;bucket.callContracts+=size;callPremiumTotal+=premium;callContractsTotal+=size;
    }else{
      bucket.putPremium+=premium;bucket.putContracts+=size;putPremiumTotal+=premium;putContractsTotal+=size;
    }
    const direction=chartFlowDirection(order);
    if(direction==="BULLISH"){bucket.bullPremium+=premium;bullPremiumTotal+=premium;}
    else if(direction==="BEARISH"){bucket.bearPremium+=premium;bearPremiumTotal+=premium;}
    else{bucket.unclearPremium+=premium;unclearPremiumTotal+=premium;}
    if(order.execution==="ASK BUY")bucket.askBuyPremium+=premium;
    else if(order.execution==="BID SELL")bucket.bidSellPremium+=premium;
    bucket.orders++;bucket.prints+=Number(order.printCount||1);orderCount++;printCount+=Number(order.printCount||1);
  }
  return{buckets,callPremiumTotal,putPremiumTotal,bullPremiumTotal,bearPremiumTotal,unclearPremiumTotal,callContractsTotal,putContractsTotal,orderCount,printCount};
}
function flowHistogramData(data=buildFlowTapeVolumeData()){
  const points=[];
  for(const bar of tvBars){
    const flow=data.buckets.get(bar.time);if(!flow)continue;
    const total=flow.callPremium+flow.putPremium;
    const directional=flow.bullPremium+flow.bearPremium;
    const net=flow.bullPremium-flow.bearPremium;
    const color=!directional||Math.abs(net)/directional<.12?"rgba(251,191,36,.48)":net>0?"rgba(52,211,153,.52)":"rgba(248,113,113,.52)";
    points.push({time:bar.time,value:total,color});
  }
  return points;
}
function refreshFlowVolumeSeries(){if(tvFlowVolume)tvFlowVolume.setData(tvStudies.flow?flowHistogramData():[]);}
function flowOutcomeForDirection(time,bias){
  const horizon=Math.max(15,tvTimeframe);
  if(bias!=="BULLISH"&&bias!=="BEARISH")return{bias:"UNCLEAR",horizon,pending:false,movePct:null,followed:null};
  const target=time+horizon*60;
  const session=chartDateET(new Date(time*1000));
  const entry=tvBars.find(bar=>bar.time===time),future=tvBars.find(bar=>bar.time>=target&&chartDateET(new Date(bar.time*1000))===session);
  if(!entry||!future)return{bias,horizon,pending:true,movePct:null,followed:null};
  const movePct=(future.close-entry.close)/Math.max(.01,entry.close);
  return{bias,horizon,pending:false,movePct,followed:bias==="BULLISH"?movePct>0:movePct<0};
}
function flowOrderDte(order){
  const expiration=isValidExpiry(order?.expiration)?order.expiration:(order?.sym?parseOCC(order.sym)?.expiration:null);
  if(!isValidExpiry(expiration))return"?";
  const parts=Object.fromEntries(new Intl.DateTimeFormat("en-US",{timeZone:MARKET_TIME_ZONE,year:"numeric",month:"2-digit",day:"2-digit"}).formatToParts(new Date(tapeTsMs(order.ts))).filter(part=>part.type!=="literal").map(part=>[part.type,part.value]));
  const tradeDate=new Date(`${parts.year}-${parts.month}-${parts.day}T00:00:00Z`),expiryDate=new Date(`${expiration}T00:00:00Z`);
  return String(Math.max(0,Math.round((expiryDate-tradeDate)/86400000)));
}
function flowExecutionShort(execution){
  const value=String(execution||"").toUpperCase();
  if(value==="ASK BUY")return"ASK";
  if(value==="BID SELL")return"BID";
  if(value==="MULTI-LEG")return"MULTI";
  if(value==="LATE PRINT")return"LATE";
  if(value==="NO NBBO")return"NO NBBO";
  if(value==="STALE NBBO")return"STALE";
  return"MID";
}
function flowMarkPremiumText(){return `$${Math.round(chartFlowMinPremium/1000)}K+`;}
function renderFlowCandleLabels(){
  const layer=document.getElementById("tv-flow-label-layer"),summary=document.getElementById("tv-flow-label-summary");
  if(!layer)return;
  layer.replaceChildren();
  if(!tvStudies.flow){if(summary)summary.textContent=`${flowMarkPremiumText()} stored flow: hidden`;return;}
  const data=buildFlowTapeVolumeData();
  if(summary){
    if(!tvBars.length)summary.textContent=`${flowMarkPremiumText()} stored flow: waiting for price candles`;
    else if(!data.orderCount)summary.textContent=`${flowMarkPremiumText()} stored flow: no qualifying orders in the loaded candle range`;
    else summary.textContent=`${flowMarkPremiumText()} stored flow · ${fN(data.orderCount)} orders / ${fN(data.printCount)} prints · BULL ${fD(data.bullPremiumTotal)} · BEAR ${fD(data.bearPremiumTotal)} · UNCLEAR ${fD(data.unclearPremiumTotal)}`;
  }
  if(!tvChart||!tvCandles||!tvBars.length||!data.orderCount||!layer.clientWidth)return;
  const range=tvChart.timeScale().getVisibleLogicalRange();
  const first=Math.max(0,Math.floor(range?.from??0)),last=Math.min(tvBars.length-1,Math.ceil(range?.to??tvBars.length-1));
  const barsByTime=new Map();
  for(let index=first;index<=last;index++){const bar=tvDisplayBars[index]||tvBars[index];if(bar)barsByTime.set(bar.time,{bar,index});}
  const span=tvTimeframe*60,candidates=[];
  for(const order of getChartFlowOrders()){
    const premium=Number(order.prem||0);if(premium<chartFlowMinPremium)continue;
    const time=Math.floor(Math.floor(tapeTsMs(order.ts)/1000)/span)*span,entry=barsByTime.get(time);if(!entry)continue;
    const {bar,index}=entry,x=tvChart.timeScale().timeToCoordinate(time),highY=tvCandles.priceToCoordinate(bar.high),lowY=tvCandles.priceToCoordinate(bar.low);
    if(!Number.isFinite(x)||!Number.isFinite(highY)||!Number.isFinite(lowY))continue;
    candidates.push({order,index,time,x,highY,lowY,premium,bias:chartFlowDirection(order)});
  }
  const maxLabels=Math.min(180,Math.max(50,Math.floor(layer.clientWidth/6)));
  const selected=(candidates.length>maxLabels?[...candidates].sort((a,b)=>b.premium-a.premium).slice(0,maxLabels):candidates).sort((a,b)=>a.index-b.index||b.premium-a.premium);
  const fragment=document.createDocumentFragment();
  const occupied=[],baseOffset=150,laneStep=28,maxLocalLanes=7,labelHalfHeight=10;
  const overlaps=box=>occupied.some(other=>box.left<other.right+4&&box.right>other.left-4&&box.top<other.bottom+3&&box.bottom>other.top-3);
  let renderedCount=0;
  [...selected].sort((a,b)=>b.premium-a.premium).forEach(item=>{
    const {order,bias}=item,outcome=flowOutcomeForDirection(item.time,bias);
    const type=order.side==="call"?"C":"P",execution=String(order.execution||"MID/UNCLEAR").replace("MID / UNCLEAR","MID/UNCLEAR"),executionShort=flowExecutionShort(order.execution),dte=flowOrderDte(order);
    const strike=Number(order.strike),strikeText=Number.isInteger(strike)?String(strike):String(strike).replace(/0+$/,"").replace(/\.$/,"");
    const arrow=bias==="BULLISH"?"▲":bias==="BEARISH"?"▼":"◆",labelText=`${arrow} ${type}${strikeText} ${executionShort} ${dte}DTE ${fD(item.premium)}`;
    const estimatedWidth=Math.max(112,Math.min(208,labelText.length*6.35+16));
    const labelX=Math.max(estimatedWidth/2+2,Math.min(layer.clientWidth-estimatedWidth/2-2,item.x));
    const preferred=bias==="BEARISH"?"above":bias==="BULLISH"?"below":order.side==="put"?"above":"below",sides=preferred==="above"?["above","below"]:["below","above"];
    let placement=null,top=null,box=null;
    for(const side of sides){for(let lane=0;lane<maxLocalLanes;lane++){
      const candidateTop=side==="above"?item.highY-baseOffset-lane*laneStep:item.lowY+baseOffset+lane*laneStep;
      if(candidateTop-labelHalfHeight<38||candidateTop+labelHalfHeight>layer.clientHeight-12)continue;
      const candidateBox={left:labelX-estimatedWidth/2,right:labelX+estimatedWidth/2,top:candidateTop-labelHalfHeight,bottom:candidateTop+labelHalfHeight};
      if(overlaps(candidateBox))continue;
      placement=side;top=candidateTop;box=candidateBox;break;
    }if(placement)break;}
    if(!placement)return;
    occupied.push(box);
    const candleY=placement==="above"?item.highY:item.lowY,labelEdgeY=top+(placement==="above"?labelHalfHeight:-labelHalfHeight);
    const connector=document.createElement("div");connector.className="tv-flow-connector";connector.style.left=`${item.x}px`;connector.style.top=`${Math.min(candleY,labelEdgeY)}px`;connector.style.height=`${Math.max(4,Math.abs(candleY-labelEdgeY))}px`;connector.style.borderLeftColor=bias==="BULLISH"?"rgba(52,211,153,.55)":bias==="BEARISH"?"rgba(251,113,133,.55)":"rgba(251,191,36,.45)";
    const badge=document.createElement("div");badge.className=`tv-flow-candle-label ${placement} ${bias.toLowerCase()}`;badge.style.left=`${labelX}px`;badge.style.top=`${top}px`;
    const main=document.createElement("span");main.className=`flow-order-main ${bias.toLowerCase()}`;main.textContent=labelText;
    const outcomeText=outcome.pending?`${outcome.horizon}m result pending`:outcome.movePct==null?`${outcome.horizon}m result unavailable`:`${outcome.horizon}m ${outcome.followed?"FOLLOWED ✓":"DID NOT FOLLOW ✕"} · SPY ${outcome.movePct>=0?"+":""}${(outcome.movePct*100).toFixed(2)}%`;
    badge.append(main);
    badge.title=`ONE STORED ORDER · ${order.side.toUpperCase()} $${order.strike} · ${execution} · ${dte}DTE · ${bias} · ${fD(item.premium)} · ${fN(order.size)} contracts · ${fN(order.printCount||1)} original print${Number(order.printCount||1)===1?"":"s"} · ${order.orderType||"ORDER"} · ${outcomeText}`;
    fragment.append(connector,badge);renderedCount++;
  });
  layer.appendChild(fragment);
  if(summary&&renderedCount<candidates.length)summary.textContent+=` · showing ${renderedCount} of ${candidates.length} visible orders as local flow marks · zoom in for all`;
}
function scheduleFlowCandleLabels(){
  if(!CHART_WINDOW_MODE&&isChartWindowOpen()){scheduleChartWindowFlowSync();return;}
  if(tvFlowLabelFrame!=null)return;
  const schedule=globalThis.requestAnimationFrame||((fn)=>setTimeout(fn,16));
  tvFlowLabelFrame=schedule(()=>{tvFlowLabelFrame=null;renderFlowCandleLabels();});
}
function heikinAshiBar(bar,previous=null){
  const close=(bar.open+bar.high+bar.low+bar.close)/4;
  const open=previous?(previous.open+previous.close)/2:(bar.open+bar.close)/2;
  return{time:bar.time,open,high:Math.max(bar.high,open,close),low:Math.min(bar.low,open,close),close,volume:bar.volume||0};
}
function buildTradingDisplayBars(bars=tvBars){
  if(tvChartMode!=="heikin")return bars.map(b=>({time:b.time,open:b.open,high:b.high,low:b.low,close:b.close,volume:b.volume||0}));
  const output=[];let previous=null;
  bars.forEach(bar=>{const candle=heikinAshiBar(bar,previous);output.push(candle);previous=candle;});
  return output;
}
function syncTradingChartModeUI(){
  document.querySelectorAll("[data-chart-mode]").forEach(btn=>{
    const active=btn.dataset.chartMode===tvChartMode;
    btn.classList.toggle("on",active);
    btn.setAttribute("aria-pressed",String(active));
  });
  const isHeikin=tvChartMode==="heikin";
  const watermark=document.getElementById("tv-chart-watermark");
  const note=document.getElementById("tv-candle-mode-note");
  const watermarkMeta=watermark?.querySelector(".tv-brand-meta");
  if(watermarkMeta)watermarkMeta.textContent=`SPY · ${isHeikin?"HEIKIN ASHI":"CANDLES"} · MASSIVE SIP · OPTIONS SWIFT CANVAS · NEW YORK TIME`;
  if(note)note.textContent=isHeikin?"Price: Heikin Ashi smoothed candles":"Price: standard OHLC candles";
}
function updateTradingChartStatus(){
  const st=document.getElementById("tv-chart-status");
  if(st&&tvBars.length&&!st.classList.contains("tv-error"))st.textContent=`OPTIONS SWIFT LIVE · ${tvBars.length.toLocaleString()} candles · ${tvTimeframe<60?tvTimeframe+"m":"1H"} · ${tvChartMode==="heikin"?"HEIKIN ASHI":"STANDARD"}`;
}
function setChartMode(mode){
  if(mode!=="candles"&&mode!=="heikin")return;
  tvChartMode=mode;
  localStorage.setItem("options_swift_chart_mode",mode);
  syncTradingChartModeUI();
  applyTradingChartData(false);
  updateTradingChartStatus();
  if(CHART_WINDOW_MODE)sendChartWindowCommand("mode",mode);
}
function emaData(bars,len){let e=null,k=2/(len+1);return bars.map(b=>{e=e==null?b.close:b.close*k+e*(1-k);return{time:b.time,value:e};});}
function bollingerData(bars,len=20,mult=2){
  const upper=[],middle=[],lower=[],window=[];
  bars.forEach(b=>{window.push(b.close);if(window.length>len)window.shift();const mean=window.reduce((a,x)=>a+x,0)/window.length;const variance=window.reduce((a,x)=>a+(x-mean)*(x-mean),0)/window.length;const sd=Math.sqrt(variance);upper.push({time:b.time,value:mean+mult*sd});middle.push({time:b.time,value:mean});lower.push({time:b.time,value:mean-mult*sd});});
  return{upper,middle,lower};
}
function studyData(bars){let pv=0,v=0;const vwap=bars.map(b=>{const q=b.volume||0;pv+=(b.vwap??((b.high+b.low+b.close)/3))*q;v+=q;return{time:b.time,value:v?pv/v:b.close};});const bb=bollingerData(bars,20,2);return{vwap,ema7:emaData(bars,7),ema9:emaData(bars,9),ema21:emaData(bars,21),ema200:emaData(bars,200),bb};}
async function loadTradingChart(force=false){
  if(CHART_WINDOW_MODE){sendChartWindowCommand("refresh");return;}
  initTradingChart(); if(!tvChart||tvLoading||!API_KEY)return;if(!force&&tvLoadedTf===tvTimeframe&&tvBars.length)return;
  tvLoading=true;const st=document.getElementById("tv-chart-status");if(st){st.textContent="Loading Massive candles…";st.classList.remove("tv-error");}
  try{
    const end=chartDateET(),start=chartStartDate();
    const j=await pg(`/v2/aggs/ticker/SPY/range/1/minute/${start}/${end}?adjusted=true&sort=asc&limit=50000`);
    const raw=(j?.results||[]).map(r=>({time:Math.floor(r.t/1000),open:r.o,high:r.h,low:r.l,close:r.c,volume:r.v||0,vwap:r.vw??r.c}));
    if(!raw.length)throw new Error("No candle data returned for this stock plan.");
    tvBars=aggregateBars(raw,tvTimeframe);tvLoadedTf=tvTimeframe;applyTradingChartData(true);
    updateTradingChartStatus();
  }catch(e){if(st){st.textContent=`Chart unavailable: ${e.message||e}`;st.classList.add("tv-error");}}
  finally{tvLoading=false;}
}
async function reconcileFinalizedTradingCandles(){
  if(CHART_WINDOW_MODE||!API_KEY||tvLoading||!tvBars.length)return;
  try{
    const day=chartDateET();
    const j=await pg(`/v2/aggs/ticker/SPY/range/1/minute/${day}/${day}?adjusted=true&sort=asc&limit=5000`);
    const raw=(j?.results||[]).map(r=>({time:Math.floor(r.t/1000),open:r.o,high:r.h,low:r.l,close:r.c,volume:r.v||0,vwap:r.vw??r.c}));
    if(!raw.length)return;
    const official=aggregateBars(raw,tvTimeframe),span=tvTimeframe*60,cutoff=Math.floor(Date.now()/1000)-12;
    const byTime=new Map(tvBars.map((bar,index)=>[bar.time,index]));
    let changed=false;
    for(const bar of official){
      if(bar.time+span>cutoff)continue; // only replace candles the server has finalized
      const index=byTime.get(bar.time);
      if(index==null){tvBars.push(bar);changed=true;continue;}
      const old=tvBars[index];
      if(old.open!==bar.open||old.high!==bar.high||old.low!==bar.low||old.close!==bar.close||old.volume!==bar.volume){tvBars[index]=bar;changed=true;}
    }
    if(changed){tvBars.sort((a,b)=>a.time-b.time);applyTradingChartData(false);}
  }catch(_){/* Keep the live chart running; retry on the next reconciliation. */}
}
function applyTradingChartData(fit=false){
  if(!tvCandles)return;
  if(!CHART_WINDOW_MODE&&isChartWindowOpen()){scheduleChartWindowSync(true);return;}
  tvDisplayBars=buildTradingDisplayBars();
  tvCandles.setData(tvDisplayBars.map(({time,open,high,low,close})=>({time,open,high,low,close})));
  tvVolume.setData(tvDisplayBars.map(b=>({time:b.time,value:b.volume,color:b.close>=b.open?"rgba(38,166,154,.55)":"rgba(239,83,80,.55)"})));
  refreshFlowVolumeSeries();
  const d=studyData(tvBars);
  tvVwap.setData(tvStudies.vwap?d.vwap:[]);tvEma7.setData(tvStudies.ema7?d.ema7:[]);tvEma9.setData(tvStudies.ema9?d.ema9:[]);tvEma21.setData(tvStudies.ema21?d.ema21:[]);tvEma200.setData(tvStudies.ema200?d.ema200:[]);
  tvBbUpper.setData(tvStudies.bb?d.bb.upper:[]);tvBbMiddle.setData(tvStudies.bb?d.bb.middle:[]);tvBbLower.setData(tvStudies.bb?d.bb.lower:[]);
  scheduleFlowCandleLabels();refreshChartLevels();if(fit)fitTradingChart();
}
function updateTradingChartTick(price){
  const lp=document.getElementById("tv-live-price");if(lp)lp.textContent=price?`$${price.toFixed(2)}`:"—";
  if(!tvBars.length||!price)return;
  const now=Math.floor(Date.now()/1000),span=tvTimeframe*60,key=Math.floor(now/span)*span;
  let b=tvBars[tvBars.length-1];
  if(!b||b.time!==key){b={time:key,open:price,high:price,low:price,close:price,volume:0,vwap:price};tvBars.push(b);}
  else{b.high=Math.max(b.high,price);b.low=Math.min(b.low,price);b.close=price;}
  if(!CHART_WINDOW_MODE&&isChartWindowOpen()){scheduleChartWindowTick(price);return;}
  if(!tvCandles)return;
  const index=tvBars.length-1;
  const displayBar=tvChartMode==="heikin"?heikinAshiBar(b,index?tvDisplayBars[index-1]:null):{time:b.time,open:b.open,high:b.high,low:b.low,close:b.close,volume:b.volume||0};
  tvDisplayBars[index]=displayBar;tvDisplayBars.length=tvBars.length;
  tvCandles.update({time:displayBar.time,open:displayBar.open,high:displayBar.high,low:displayBar.low,close:displayBar.close});
  tvVolume.update({time:displayBar.time,value:displayBar.volume,color:displayBar.close>=displayBar.open?"rgba(38,166,154,.55)":"rgba(239,83,80,.55)"});
  scheduleFlowCandleLabels();
  const d=studyData(tvBars);if(tvStudies.vwap)tvVwap.update(d.vwap[d.vwap.length-1]);if(tvStudies.ema7)tvEma7.update(d.ema7[d.ema7.length-1]);if(tvStudies.ema9)tvEma9.update(d.ema9[d.ema9.length-1]);if(tvStudies.ema21)tvEma21.update(d.ema21[d.ema21.length-1]);if(tvStudies.ema200)tvEma200.update(d.ema200[d.ema200.length-1]);if(tvStudies.bb){tvBbUpper.update(d.bb.upper[d.bb.upper.length-1]);tvBbMiddle.update(d.bb.middle[d.bb.middle.length-1]);tvBbLower.update(d.bb.lower[d.bb.lower.length-1]);}
}
function setChartTimeframe(tf,btn){tvTimeframe=+tf;document.querySelectorAll("[data-tf]").forEach(b=>b.classList.toggle("on",+b.dataset.tf===tvTimeframe));tvLoadedTf=null;if(CHART_WINDOW_MODE){sendChartWindowCommand("timeframe",tvTimeframe);return;}loadTradingChart(true);}
function toggleChartStudy(name,btn){tvStudies[name]=!tvStudies[name];btn?.classList.toggle("on",tvStudies[name]);applyTradingChartData(false);if(CHART_WINDOW_MODE)sendChartWindowCommand("study",{name,value:tvStudies[name]});}
function setChartFlowMinPremium(value,silent=false){
  const next=Number(value);if(!FLOW_MARK_PREMIUM_LEVELS.has(next))return;
  chartFlowMinPremium=next;localStorage.setItem("options_swift_chart_flow_min",String(next));
  const select=document.getElementById("tv-flow-premium-select");if(select)select.value=String(next);
  refreshFlowVolumeSeries();scheduleFlowCandleLabels();
  if(!silent){if(CHART_WINDOW_MODE)sendChartWindowCommand("flowPremium",next);else if(isChartWindowOpen())scheduleChartWindowSync(true);}
}
function setStudyColor(name,color,silent=false){tvColors[name]=color;const map={vwap:[tvVwap],ema7:[tvEma7],ema9:[tvEma9],ema21:[tvEma21],ema200:[tvEma200],bb:[tvBbUpper,tvBbMiddle,tvBbLower]};(map[name]||[]).forEach(series=>series?.applyOptions({color}));const dot=document.getElementById("tv-dot-"+name);if(dot)dot.style.background=color;if(CHART_WINDOW_MODE&&!silent)sendChartWindowCommand("color",{name,color});}
function fitTradingChart(){tvChart?.timeScale().fitContent();tvVolumeChart?.timeScale().fitContent();scheduleFlowCandleLabels();}
function levelFromText(id){const t=document.getElementById(id)?.textContent||"";const m=t.match(/(\d+(?:\.\d+)?)/);return m?+m[1]:null;}
function refreshChartLevels(){if(!tvCandles)return;tvPriceLines.forEach(l=>{try{tvCandles.removePriceLine(l)}catch(_){}});tvPriceLines=[];if(!tvStudies.levels)return;const levels=[[liveWallLevels.callPremium,"CALL PREMIUM","#22c55e",0],[liveWallLevels.putPremium,"PUT PREMIUM","#ef4444",0],[liveWallLevels.callPressure,"CALL PRESSURE","#86efac",2],[liveWallLevels.putPressure,"PUT PRESSURE","#fca5a5",2],[liveWallLevels.callGex,"CALL GEX","#14b8a6",1],[liveWallLevels.putGex,"PUT GEX","#fb7185",1],[levelFromText("gex-flip"),"GAMMA FLIP","#38bdf8",2]];for(const [price,title,color,lineStyle] of levels){if(!Number.isFinite(+price)||+price<=0)continue;tvPriceLines.push(tvCandles.createPriceLine({price:+price,color,lineWidth:title.includes("PREMIUM")?2:1,lineStyle,axisLabelVisible:true,title}));}}

function isChartWindowOpen(){return !CHART_WINDOW_MODE&&!!chartExternalWindow&&!chartExternalWindow.closed;}
function setDetachedChartState(detached){document.querySelector(".tv-shell")?.classList.toggle("chart-detached",detached);}
function openChartWindow(){
  if(CHART_WINDOW_MODE)return;
  if(isChartWindowOpen()){focusChartWindow();scheduleChartWindowSync(true);return;}
  const url=new URL(location.href);url.searchParams.set("chartWindow","1");url.hash="chart";
  chartExternalWindow=window.open(url.toString(),"optionsSwiftChartWindow","width=1550,height=950,resizable=yes,scrollbars=no");
  if(!chartExternalWindow){const st=document.getElementById("tv-chart-status");if(st){st.textContent="Allow this site to open the chart window";st.classList.add("tv-error");}return;}
  setDetachedChartState(true);chartExternalWindow.focus();
  clearInterval(chartWindowCloseTimer);chartWindowCloseTimer=setInterval(()=>{if(!isChartWindowOpen())restoreEmbeddedChart();},600);
  if(!tvBars.length)loadTradingChart(true);
}
function focusChartWindow(){if(isChartWindowOpen())chartExternalWindow.focus();else openChartWindow();}
function closeChartWindow(){if(isChartWindowOpen())chartExternalWindow.close();restoreEmbeddedChart();}
function restoreEmbeddedChart(){
  clearInterval(chartWindowCloseTimer);chartWindowCloseTimer=null;
  clearTimeout(chartWindowSyncTimer);chartWindowSyncTimer=null;
  clearTimeout(chartWindowTickTimer);chartWindowTickTimer=null;chartWindowPendingPrice=null;
  clearTimeout(chartWindowFlowSyncTimer);chartWindowFlowSyncTimer=null;chartWindowFlowSignature="";
  chartExternalWindow=null;setDetachedChartState(false);
  if(!CHART_WINDOW_MODE){initTradingChart();applyTradingChartData(true);updateTradingChartStatus();}
}
function chartWindowLargeOrders(){
  return getChartFlowOrders().map(o=>({chartFlowId:o.chartFlowId,expiration:o.expiration,ts:o.ts,firstMs:o.firstMs,side:o.side,size:o.size,prem:o.prem,price:o.price,printCount:o.printCount||1,sym:o.sym,strike:o.strike,execution:o.execution,direction:o.direction,orderType:o.orderType,capturedAt:o.capturedAt}));
}
function chartWindowFlowDigest(orders){
  const levels=Object.values(liveWallLevels).map(v=>Number.isFinite(+v)?+v:"").join(":");
  return `${chartFlowMinPremium}|${levels}|${orders.length}|${orders.slice(0,32).map(o=>`${o.chartFlowId}:${o.prem}:${o.size}:${o.printCount}:${o.capturedAt}`).join("|")}`;
}
function sendChartWindowSnapshot(){
  if(!isChartWindowOpen())return;
  const largeOrders=chartWindowLargeOrders();chartWindowFlowSignature=chartWindowFlowDigest(largeOrders);
  chartExternalWindow.postMessage({type:"OPTIONS_SWIFT_CHART_SNAPSHOT",bars:tvBars,largeOrders,timeframe:tvTimeframe,chartMode:tvChartMode,flowMarkMinPremium:chartFlowMinPremium,studies:{...tvStudies},colors:{...tvColors},liveWallLevels:{...liveWallLevels},gammaFlip:levelFromText("gex-flip"),spyPrice},"*");
}
function scheduleChartWindowSync(immediate=false){
  if(!isChartWindowOpen())return;
  if(immediate){clearTimeout(chartWindowSyncTimer);chartWindowSyncTimer=null;sendChartWindowSnapshot();return;}
  if(chartWindowSyncTimer)return;chartWindowSyncTimer=setTimeout(()=>{chartWindowSyncTimer=null;sendChartWindowSnapshot();},120);
}
function sendChartWindowTick(){
  if(!isChartWindowOpen()||!Number.isFinite(chartWindowPendingPrice))return;
  const price=chartWindowPendingPrice;chartWindowPendingPrice=null;
  chartExternalWindow.postMessage({type:"OPTIONS_SWIFT_CHART_TICK",price,spyPrice},"*");
}
function scheduleChartWindowTick(price){
  const next=Number(price);if(!isChartWindowOpen()||!Number.isFinite(next))return;
  chartWindowPendingPrice=next;if(chartWindowTickTimer)return;
  chartWindowTickTimer=setTimeout(()=>{chartWindowTickTimer=null;sendChartWindowTick();},80);
}
function sendChartWindowFlowSync(force=false){
  if(!isChartWindowOpen())return;
  const largeOrders=chartWindowLargeOrders(),signature=chartWindowFlowDigest(largeOrders);
  if(!force&&signature===chartWindowFlowSignature)return;
  chartWindowFlowSignature=signature;
  chartExternalWindow.postMessage({type:"OPTIONS_SWIFT_CHART_FLOW_SYNC",largeOrders,flowMarkMinPremium:chartFlowMinPremium,liveWallLevels:{...liveWallLevels}},"*");
}
function scheduleChartWindowFlowSync(force=false){
  if(!isChartWindowOpen())return;
  if(force){clearTimeout(chartWindowFlowSyncTimer);chartWindowFlowSyncTimer=null;sendChartWindowFlowSync(true);return;}
  if(chartWindowFlowSyncTimer)return;
  chartWindowFlowSyncTimer=setTimeout(()=>{chartWindowFlowSyncTimer=null;sendChartWindowFlowSync(false);},300);
}
function sendChartWindowCommand(command,value){if(CHART_WINDOW_MODE&&window.opener&&!window.opener.closed)window.opener.postMessage({type:"OPTIONS_SWIFT_CHART_COMMAND",command,value},"*");}
function receiveChartWindowSnapshot(data){
  const shouldFit=!tvBars.length||tvTimeframe!==+data.timeframe;
  tvBars=Array.isArray(data.bars)?data.bars:[];tvTimeframe=+data.timeframe||1;tvLoadedTf=tvTimeframe;tvChartMode=data.chartMode==="heikin"?"heikin":"candles";
  if(FLOW_MARK_PREMIUM_LEVELS.has(+data.flowMarkMinPremium))chartFlowMinPremium=+data.flowMarkMinPremium;
  Object.assign(tvStudies,data.studies||{});Object.assign(tvColors,data.colors||{});liveWallLevels=data.liveWallLevels||liveWallLevels;spyPrice=Number(data.spyPrice)||spyPrice;
  chartFlowOrders=(Array.isArray(data.largeOrders)?data.largeOrders:[]).map(normalizeChartFlowOrder).filter(Boolean);chartFlowArchiveLoaded=true;
  tapeGroupedCache=[...chartFlowOrders];tapeGroupedCacheAt=Date.now();tapeGroupedDirty=false;tapePrints=[];
  setChartFlowStorageStatus(`● ${chartFlowOrders.length.toLocaleString()} stored $200K+ order${chartFlowOrders.length===1?"":"s"} · synced from dashboard`,"#34d399");
  document.querySelectorAll("[data-tf]").forEach(b=>b.classList.toggle("on",+b.dataset.tf===tvTimeframe));
  document.querySelectorAll("[id^='tv-'][id$='-btn']").forEach(b=>{const name=b.id.slice(3,-4);if(name in tvStudies)b.classList.toggle("on",!!tvStudies[name]);});
  for(const [name,color] of Object.entries(tvColors)){const input=document.querySelector(`input[onchange*="'${name}'"]`);if(input)input.value=color;setStudyColor(name,color,true);}
  const flip=document.getElementById("gex-flip");if(flip&&Number.isFinite(+data.gammaFlip))flip.textContent=String(data.gammaFlip);
  const lp=document.getElementById("tv-live-price");if(lp)lp.textContent=spyPrice?`$${spyPrice.toFixed(2)}`:"—";
  const flowSelect=document.getElementById("tv-flow-premium-select");if(flowSelect)flowSelect.value=String(chartFlowMinPremium);
  initTradingChart();syncTradingChartModeUI();applyTradingChartData(shouldFit);updateTradingChartStatus();
}
function receiveChartWindowFlowSync(data){
  if(FLOW_MARK_PREMIUM_LEVELS.has(+data.flowMarkMinPremium))chartFlowMinPremium=+data.flowMarkMinPremium;
  liveWallLevels=data.liveWallLevels||liveWallLevels;
  chartFlowOrders=(Array.isArray(data.largeOrders)?data.largeOrders:[]).map(normalizeChartFlowOrder).filter(Boolean);chartFlowArchiveLoaded=true;
  tapeGroupedCache=[...chartFlowOrders];tapeGroupedCacheAt=Date.now();tapeGroupedDirty=false;tapePrints=[];
  setChartFlowStorageStatus(`● ${chartFlowOrders.length.toLocaleString()} stored $200K+ order${chartFlowOrders.length===1?"":"s"} · synced from dashboard`,"#34d399");
  const flowSelect=document.getElementById("tv-flow-premium-select");if(flowSelect)flowSelect.value=String(chartFlowMinPremium);
  refreshFlowVolumeSeries();scheduleFlowCandleLabels();refreshChartLevels();
}
function handleChartWindowMessage(event){
  const data=event.data||{};
  if(CHART_WINDOW_MODE){
    if(event.source!==window.opener)return;
    if(data.type==="OPTIONS_SWIFT_CHART_SNAPSHOT")receiveChartWindowSnapshot(data);
    else if(data.type==="OPTIONS_SWIFT_CHART_TICK"&&Number.isFinite(+data.price)){spyPrice=Number.isFinite(+data.spyPrice)?+data.spyPrice:+data.price;updateTradingChartTick(+data.price);}
    else if(data.type==="OPTIONS_SWIFT_CHART_FLOW_SYNC")receiveChartWindowFlowSync(data);
    return;
  }
  if(event.source!==chartExternalWindow)return;
  if(data.type==="OPTIONS_SWIFT_CHART_READY"){scheduleChartWindowSync(true);return;}
  if(data.type!=="OPTIONS_SWIFT_CHART_COMMAND")return;
  if(data.command==="timeframe"){tvTimeframe=+data.value||1;tvLoadedTf=null;loadTradingChart(true);}
  else if(data.command==="refresh"){tvLoadedTf=null;loadTradingChart(true);}
  else if(data.command==="mode"){setChartMode(data.value);scheduleChartWindowSync(true);}
  else if(data.command==="study"&&data.value?.name in tvStudies){tvStudies[data.value.name]=!!data.value.value;scheduleChartWindowSync(true);}
  else if(data.command==="flowPremium"&&FLOW_MARK_PREMIUM_LEVELS.has(+data.value)){setChartFlowMinPremium(+data.value,true);scheduleChartWindowSync(true);}
  else if(data.command==="color"&&data.value?.name in tvColors){tvColors[data.value.name]=data.value.color;scheduleChartWindowSync(true);}
}
function initChartWindowMode(){
  document.body.classList.add("chart-window-mode");document.getElementById("main")?.classList.add("on");document.getElementById("tc-chart")?.classList.add("on");
  window.addEventListener("message",handleChartWindowMessage);
  if(window.opener&&!window.opener.closed)window.opener.postMessage({type:"OPTIONS_SWIFT_CHART_READY"},"*");
  else{const st=document.getElementById("tv-chart-status");if(st){st.textContent="Open this chart from the main dashboard";st.classList.add("tv-error");}}
}

function paintStrikeVolumeChart(){
  if(!chartStrike)return;
  const visible=!document.hidden&&document.getElementById("tc-imbalance")?.classList.contains("on");
  if(!visible){strikeChartNeedsPaint=true;return;}
  chartStrike.resize();
  chartStrike.update("none");
  strikeChartNeedsPaint=false;
}

function renderCharts(calls,puts){
  // The main price chart is powered by real Massive aggregate candles.
  // Keep the call-versus-put strike-volume chart on the Imbalance page.
  const co={responsive:true,maintainAspectRatio:false,animation:false,responsiveAnimationDuration:0,plugins:{legend:{labels:{color:"#b8cad9",font:{family:"Courier New",size:11}}}},
    scales:{x:{ticks:{color:"#9fb4c8",font:{family:"Courier New",size:11,weight:"600"}},grid:{color:"#1a2840"}},
            y:{ticks:{color:"#9fb4c8",font:{family:"Courier New",size:11,weight:"600"}},grid:{color:"#1a2840"}}}};
  // call vs put volume by strike
  const byS={};
  calls.forEach(c=>{const s=c.details?.strike_price;if(!s)return;if(!byS[s])byS[s]={s,cv:0,pv:0};byS[s].cv+=c.day?.volume??0;});
  puts.forEach(c=>{const s=c.details?.strike_price;if(!s)return;if(!byS[s])byS[s]={s,cv:0,pv:0};byS[s].pv+=c.day?.volume??0;});
  const top=Object.values(byS).sort((a,b)=>b.cv+b.pv-a.cv-a.pv).slice(0,16).sort((a,b)=>a.s-b.s);
  const labels=top.map(r=>"$"+r.s),callValues=top.map(r=>r.cv),putValues=top.map(r=>r.pv);
  const signature=JSON.stringify([labels,callValues,putValues]);
  if(chartStrike){
    if(signature===strikeChartSignature)return;
    chartStrike.data.labels=labels;
    chartStrike.data.datasets[0].data=callValues;
    chartStrike.data.datasets[1].data=putValues;
    strikeChartSignature=signature;
    paintStrikeVolumeChart();
    return;
  }
  const canvas=document.getElementById("strike-c");
  if(!canvas||typeof Chart!=="function")return;
  chartStrike=new Chart(canvas.getContext("2d"),{type:"bar",
    data:{labels,datasets:[
      {label:"calls",data:callValues,backgroundColor:"#34d399cc",borderRadius:2},
      {label:"puts",data:putValues,backgroundColor:"#f87171cc",borderRadius:2}
    ]},
    options:{...co,scales:{x:{...co.scales.x,ticks:{...co.scales.x.ticks,color:"#fff"}},y:{...co.scales.y,ticks:{...co.scales.y.ticks,callback:v=>v>=1e3?`${(v/1e3).toFixed(0)}K`:v}}}}});
  strikeChartSignature=signature;
}

// ─── key gate ─────────────────────────────────────────────────────────────────
function showGate(){
  disconnectSpyWS();
  disconnectMassiveWS();
  stopSpyPoll();
  const stocksInput=document.getElementById("ki");
  const optionsInput=document.getElementById("ki-massive");
  if(stocksInput) stocksInput.value=API_KEY||"";
  if(optionsInput) optionsInput.value=MASSIVE_KEY||"";
  document.getElementById("key-gate").style.display="flex";
  document.getElementById("main").classList.remove("on");
  document.getElementById("chg-key-btn").style.display="none";
  clearInterval(arTimer);
}
function hideGate(){
    const m = document.getElementById("main"); if(m) m.classList.add("on");
    const k = document.getElementById("key-gate"); if(k) k.remove();
    const b = document.getElementById("chg-key-btn"); if(b) b.remove();
}

async function tryConnect(){
    return;
}

// ─── UI controls ──────────────────────────────────────────────────────────────
function switchTab(btn,name){
  document.querySelectorAll(".tc").forEach(e=>e.classList.remove("on"));
  document.getElementById("tc-"+name).classList.add("on");
  document.querySelectorAll(".tabs .btn:not(#ar-btn)").forEach(b=>b.classList.remove("on"));
  btn.classList.add("on");
  if(name==="imbalance")requestAnimationFrame(paintStrikeVolumeChart);
  if(name==="chart"&&!isChartWindowOpen()) setTimeout(()=>{initTradingChart();loadTradingChart(false);scheduleFlowCandleLabels();},30);
}
function setCt(v){
  resetTapePage();
  ctFilter=v;["all","call","put"].forEach(x=>{const e=document.getElementById("ct-"+x);if(e)e.classList.toggle("on",x===v);});renderFlowTape();
}
function setSrt(v){
  resetTapePage();
  sortField=v;
  [["sv","time"],["sp","premium"],["ss","size"],["sw","whale"]].forEach(([id,val])=>{
    const e=document.getElementById(id);if(e)e.classList.toggle("on",val===v);
  });
  renderFlowTape();
}
function setTapeViewMode(value){
  resetTapePage();
  tapeViewMode=value==="raw"?"raw":"grouped";
  localStorage.setItem("tape_view_mode",tapeViewMode);
  const select=document.getElementById("tape-view-mode");
  if(select) select.value=tapeViewMode;
  renderFlowTape();
}

function setTapePremium(value){
  resetTapePage();
  const custom=document.getElementById("tape-premium-custom");
  if(value==="custom"){
    if(custom){custom.style.display="inline-block";custom.focus();}
    const saved=+(localStorage.getItem("tape_premium_custom")||0);
    tapePremiumMin=saved;
  }else{
    if(custom) custom.style.display="none";
    tapePremiumMin=Math.max(0,Number(value)||0);
  }
  localStorage.setItem("tape_premium_min",String(tapePremiumMin));
  renderFlowTape();
}
let tapePremiumInputTimer=null;
function setTapePremiumCustom(value){
  resetTapePage();
  tapePremiumMin=Math.max(0,Number(value)||0);
  localStorage.setItem("tape_premium_custom",String(tapePremiumMin));
  localStorage.setItem("tape_premium_min",String(tapePremiumMin));
  clearTimeout(tapePremiumInputTimer);
  tapePremiumInputTimer=setTimeout(renderFlowTape,250);
}
function initTapePremiumFilter(){
  const mode=document.getElementById("tape-view-mode");
  if(mode) mode.value=tapeViewMode;
  const select=document.getElementById("tape-premium-filter");
  const custom=document.getElementById("tape-premium-custom");
  if(!select) return;
  const presets=[0,50000,100000,200000,300000,500000,1000000];
  if(presets.includes(tapePremiumMin)){
    select.value=String(tapePremiumMin);
    if(custom) custom.style.display="none";
  }else if(tapePremiumMin>0){
    select.value="custom";
    if(custom){custom.style.display="inline-block";custom.value=String(tapePremiumMin);}
  }else select.value="0";
}
function toggleAR(){
  autoRef=!autoRef;const btn=document.getElementById("ar-btn");
  btn.textContent=autoRef?"● LIVE":"○ paused"; btn.classList.toggle("on",autoRef);
  clearInterval(arTimer);
  if(autoRef&&(API_KEY||DEMO_MODE)){fetchAll();arTimer=setInterval(fetchAll,3000);}
}
function setStatus(t){document.getElementById("status-txt").textContent=t;}
function showErr(m){const e=document.getElementById("errbox");e.textContent="⚠ "+m;e.style.display="block";}

// ═════════════════════════════════════════════════════════════════════════════
// ── MASSIVE.COM OPTIONS WEBSOCKET (real-time trade stream) ───────────────────
// ═════════════════════════════════════════════════════════════════════════════
// Streams live option trades + NBBO quotes via wss://socket.massive.com/options.
// Uses Polygon-compatible protocol: auth → subscribe T.O:<OCC_TICKER>,Q.O:<OCC_TICKER>.
// Subscriptions are synced to the current chain after every fetchAll().

// Build OCC ticker: O:SPY + YYMMDD + C/P + strike*1000 zero-padded to 8
function occTicker(expYMD, type, strike){
  if(!expYMD || !type || strike==null) return null;
  const d = expYMD.replace(/-/g,"").slice(2); // 2025-12-19 → 251219
  const t = type === "call" ? "C" : "P";
  const s = Math.round(strike * 1000).toString().padStart(8, "0");
  return `O:SPY${d}${t}${s}`;
}

// Reverse: parse OCC ticker into fields
function parseOCC(sym){
  const m = /^O:([A-Z]+)(\d{6})([CP])(\d{8})$/.exec(sym||"");
  if(!m) return null;
  return {
    underlying: m[1],
    expiration: `20${m[2].slice(0,2)}-${m[2].slice(2,4)}-${m[2].slice(4,6)}`,
    type: m[3] === "C" ? "call" : "put",
    strike: +m[4] / 1000
  };
}

function updateOptWsBadge(text, bg, color, border){
  const b = document.getElementById("opt-ws-badge");
  if(!b) return;
  if(!MASSIVE_KEY){ b.style.display = "none"; return; }
  b.style.display = "inline-block";
  b.textContent = text;
  b.style.background = bg;
  b.style.color = color;
  b.style.border = "1px solid " + border;
}

function connectMassiveWS(){
    return;
}

function disconnectMassiveWS(){
    return;
}

function unsubscribeAllMassiveContracts(){
  if(massiveWS && massiveWS.readyState===1 && massiveSubs.size){
    const all=[...massiveSubs];
    for(let i=0;i<all.length;i+=100){
      const batch=all.slice(i,i+100);
      const params=batch.flatMap(t=>["T."+t,"Q."+t]).join(",");
      try { massiveWS.send(JSON.stringify({action:"unsubscribe",params})); } catch(_){}
    }
  }
  massiveSubs.clear();
  optionQuoteMap.clear();
}

// Sync subscriptions to match current chain — call after every fetchAll()
function syncMassiveSubs(){
    return;
}

function normalizeOptionWsTs(raw){
  let ts = +(raw ?? Date.now());
  if(ts < 1e15) ts *= 1e6; // Massive options WS timestamps are Unix ms → ns
  return ts;
}

function handleMassiveQuote(msg){
  const parsed=parseOCC(msg.sym);
  if(!parsed || parsed.expiration!==getSelectedExpiry()) return;
  const bid = +(msg.bp ?? 0);
  const ask = +(msg.ap ?? 0);
  if(bid < 0 || ask <= 0 || ask < bid) return;
  const q = {
    bid, ask,
    bidSize:+(msg.bs??0),
    askSize:+(msg.as??0),
    ts:normalizeOptionWsTs(msg.t)
  };
  const history = optionQuoteMap.get(msg.sym) || [];
  history.push(q);
  history.sort((a,b)=>a.ts-b.ts);
  optionQuoteMap.set(msg.sym,history.slice(-30));
  massiveQuoteCount++;
  // Quotes arrive far more often than trades. Batch live MARK/P&L refreshes so both
  // Flow Tape panels update continuously without forcing a layout on every quote.
  if(!pressureQuoteRenderTimer && document.getElementById("tc-flow")?.classList.contains("on")){
    pressureQuoteRenderTimer=setTimeout(()=>{
      pressureQuoteRenderTimer=null;
      if(document.getElementById("tc-flow")?.classList.contains("on")){
        renderPressureTape(true);
        renderFlowTape();
      }
    },500);
  }
}

function classifyOrderPressure(sym,type,price,tradeTs,conditions){
  const conds = (Array.isArray(conditions)?conditions:[]).map(Number).filter(Number.isFinite);
  if(conds.some(c=>CANCELED_OPTION_CONDITIONS.has(c))) return {skip:true};

  const isLate = conds.some(c=>LATE_OPTION_CONDITIONS.has(c));
  const isMultiLeg = conds.some(c=>MULTILEG_OPTION_CONDITIONS.has(c));
  const isISO = conds.includes(219);
  const history = optionQuoteMap.get(sym) || [];
  const quote = [...history].reverse().find(q=>q.ts<=tradeTs);

  if(isMultiLeg) return {direction:"UNCLEAR",execution:"MULTI-LEG",quality:"MULTI-LEG",bid:quote?.bid,ask:quote?.ask};
  if(isLate) return {direction:"UNCLEAR",execution:"LATE PRINT",quality:"LATE",bid:quote?.bid,ask:quote?.ask};
  if(!quote) return {direction:"UNCLEAR",execution:"NO NBBO",quality:"NO LIVE NBBO",bid:null,ask:null};

  const quoteAgeMs = (tradeTs-quote.ts)/1e6;
  if(quoteAgeMs>30000) return {direction:"UNCLEAR",execution:"STALE NBBO",quality:"STALE QUOTE",bid:quote.bid,ask:quote.ask};

  const spread = Math.max(0,quote.ask-quote.bid);
  const tolerance = Math.max(0.01,spread*0.08);
  let execution = "MID / UNCLEAR";
  if(price >= quote.ask-tolerance) execution = "ASK BUY";
  else if(price <= quote.bid+tolerance) execution = "BID SELL";

  let direction = "UNCLEAR";
  if(execution==="ASK BUY") direction = type==="call"?"BULLISH":"BEARISH";
  else if(execution==="BID SELL") direction = type==="call"?"BEARISH":"BULLISH";

  return {
    direction,execution,
    quality:isISO?"ISO":"LIVE NBBO",
    bid:quote.bid,ask:quote.ask
  };
}

// Handle incoming options trade event
function handleMassiveTrade(msg){
  const parsed = parseOCC(msg.sym);
  if(!parsed || parsed.expiration!==getSelectedExpiry()) return;
  const { strike, type } = parsed;
  const price = +(msg.p ?? 0);
  const size  = +(msg.s ?? msg.q ?? 1);
  if(price <= 0) return;
  const prem  = price * size * 100;
  const ts = normalizeOptionWsTs(msg.t ?? msg.sip_timestamp);
  const conditions = Array.isArray(msg.c) ? msg.c : [];

  // Massive's sequence is unique per contract. Include it so separate prints
  // sharing one millisecond are preserved instead of being collapsed.
  const exchange = msg.x ?? msg.exchange ?? null;
  const tradeKey = `${msg.sym}:${exchange??"no-exchange"}:${msg.q??"no-seq"}:${ts}:${price}:${size}`;
  if(seenOptionTradeKeys.has(tradeKey)) return;
  seenOptionTradeKeys.add(tradeKey);
  seenOptionTradeQueue.push(tradeKey);
  if(seenOptionTradeQueue.length>5000){
    const old = seenOptionTradeQueue.shift();
    seenOptionTradeKeys.delete(old);
  }

  // Enrich with IV/delta from latest chain snapshot if we have it
  const c = chain.find(x => x.details?.strike_price === strike && x.details?.contract_type === type);

  const cls = classifyOrderPressure(msg.sym,type,price,ts,conditions);
  tapePrints.unshift({
    sym: msg.sym,
    ts, side: type, strike, price, size, prem,
    iv:    c?.implied_volatility,
    delta: c?.greeks?.delta,
    conditions,
    execution: cls.skip ? "UNCLEAR" : cls.execution,
    direction: cls.skip ? "UNCLEAR" : cls.direction,
    bid: cls.skip ? null : cls.bid,
    ask: cls.skip ? null : cls.ask,
    exchange,
    isNew: true,
    source: "ws"
  });
  tapePrints = tapePrints.slice(0, TAPE_RAW_MAX);
  tapeGroupedDirty=true;
  scheduleTapePersist();
  scheduleChartFlowArchive();

  if(!cls.skip){
    addPressurePrint({
      id:tradeKey,sym:msg.sym,ts,expiration:parsed.expiration,side:type,strike,price,size,prem,conditions,
      direction:cls.direction,
      execution:cls.execution,
      quality:cls.quality,
      bid:cls.bid,
      ask:cls.ask
    },{broadcast:true,persist:true});
  }
  massiveTradeCount++;
  scheduleTapeRender();
}

// Throttle renders: bursts of ticks shouldn't trigger 100 layouts/sec
function scheduleTapeRender(){
  if(tapeRenderTimer) return;
  tapeRenderTimer = setTimeout(() => {
    tapeRenderTimer = null;
    // Only re-render if the flow tape tab is visible (cheap guard)
    if(document.getElementById("tc-flow")?.classList.contains("on")){
      renderFlowTape();
    } else {
      // still update the print count even if tab hidden
      const rct = document.getElementById("rct");
      if(rct) rct.textContent = tapePrints.length + " prints";
    }
    renderPressureTape();
    updatePremiumWallDisplays();
    // Refresh the chart directly from the new streaming print. Persistence runs
    // separately and must never delay a live label or flow-volume bar.
    if(tvChart || isChartWindowOpen()){
      refreshFlowVolumeSeries();
      scheduleFlowCandleLabels();
    }
  }, 100);
}

// ── WS range filter UI ────────────────────────────────────────────────────────
function setWsRange(v){
  const n = Math.max(0, +v || 0);
  wsRangeDollars = n;
  localStorage.setItem("ws_range_dollars", String(n));
  const inp = document.getElementById("ws-range-input");
  const allBtn = document.getElementById("ws-range-all");
  if(n === 0){
    if(inp) inp.value = "";
    if(allBtn) allBtn.classList.add("on");
  } else {
    if(inp && +inp.value !== n) inp.value = n;
    if(allBtn) allBtn.classList.remove("on");
  }
  // Force a full resub: clear current subs server-side then re-sync
  if(massiveAlive && massiveWS && massiveWS.readyState === 1 && massiveSubs.size){
    const all = [...massiveSubs];
    const chunk = (arr, n) => { const out=[]; for(let i=0;i<arr.length;i+=n) out.push(arr.slice(i,i+n)); return out; };
    chunk(all, 100).forEach(batch => {
      try { massiveWS.send(JSON.stringify({action:"unsubscribe", params:batch.flatMap(t=>["T."+t,"Q."+t]).join(",")})); } catch(_){}
    });
    massiveSubs.clear();
  }
  syncMassiveSubs();
}

// ── WS debug console ──────────────────────────────────────────────────────────
function toggleWsDebug(){
  wsDebugOn = !wsDebugOn;
  const panel = document.getElementById("ws-debug-panel");
  const btn   = document.getElementById("ws-dbg-btn");
  if(panel) panel.style.display = wsDebugOn ? "block" : "none";
  if(btn)   btn.classList.toggle("on", wsDebugOn);
  if(wsDebugOn) renderWsDebug();
}
function clearWsDebug(){
  wsDebugLog = [];
  renderWsDebug();
}
function logWsDebug(msgs){
  const now = `${formatMarketTime(new Date())} ${marketZoneName(new Date())}`;
  msgs.forEach(m => {
    wsDebugLog.unshift({ t: now, m });
  });
  wsDebugLog = wsDebugLog.slice(0, 20);
  renderWsDebug();
}
function renderWsDebug(){
  if(!wsDebugOn) return;
  const el = document.getElementById("ws-debug-log");
  if(!el) return;
  if(!wsDebugLog.length){
    el.innerHTML = "<div style='color:var(--dim);padding:8px 0'>No frames received yet. Connect to see live messages.</div>";
    return;
  }
  el.innerHTML = wsDebugLog.map(({t, m}) => {
    const ev = m.ev || "?";
    const col = ev === "T" ? "#34d399" : ev === "Q" ? "#38bdf8" : ev === "status" ? "#fbbf24" : "#7a8ba8";
    const json = JSON.stringify(m);
    // Highlight event type
    const body = json.replace(/"ev":"([^"]+)"/, `"ev":"<span style="color:${col};font-weight:700">$1</span>"`);
    return `<div style="padding:2px 0;border-bottom:1px solid rgba(26,40,64,.4)"><span style="color:#4a6080">${t}</span> ${body}</div>`;
  }).join("");
}

// ─── boot ─────────────────────────────────────────────────────────────────────

// ── SPY price updater (shared by WS and REST poll) ────────────────────────────
function applySpyPrice(newP, source){
  if(!newP || newP <= 0) return;
  const prev = spyPrice;
  spyPrice = newP;
  const el = document.getElementById("spy-v"); if(!el) return;
  el.textContent = newP.toFixed(2);
  if(prev && newP !== prev){
    el.style.color = newP > prev ? "var(--green)" : "var(--red)";
    setTimeout(()=>{ el.style.color="var(--bright)"; }, 600);
  } else { el.style.color = "var(--bright)"; }
  if(spyPrevClose){
    const chg = ((newP - spyPrevClose)/spyPrevClose*100).toFixed(2);
    const ce = document.getElementById("spy-c");
    ce.textContent = `${+chg>=0?"▲":"▼"} ${Math.abs(chg)}%`;
    ce.style.color = +chg>=0 ? "var(--green)" : "var(--red)";
  }
  const srcEl = document.getElementById("spy-src");
  if(srcEl){
    if(source === "ws"){
      srcEl.textContent = "⚡ massive ws live";
      srcEl.style.color = "var(--green)";
    } else if(source === "rest"){
      srcEl.textContent = "⚡ massive REST";
      srcEl.style.color = "var(--accent)";
    } else if(source === "options"){
      // Derived from options chain underlying_asset.price — works with any options plan
      srcEl.textContent = "⚡ options chain (derived)";
      srcEl.style.color = "var(--accent)";
    } else if(source === "eod"){
      srcEl.textContent = "⚠ prev-close EOD";
      srcEl.style.color = "var(--amber)";
    }
  }
  updateTradingChartTick(newP);
}

// Reject isolated bad/late stock prints before they can permanently stretch a wick.
// A move outside fresh NBBO or far from the last accepted price must repeat before use.
function validatedSpyTradePrice(rawPrice,ts=Date.now()){
  const price=Number(rawPrice);
  if(!Number.isFinite(price)||price<=0)return null;
  const reference=Number(spyPrice);
  const nbboFresh=Number.isFinite(spyNbbo.bid)&&Number.isFinite(spyNbbo.ask)&&spyNbbo.ask>=spyNbbo.bid&&ts-spyNbbo.ts<4000;
  let suspicious=false;
  if(nbboFresh){
    const spread=Math.max(.01,spyNbbo.ask-spyNbbo.bid);
    const buffer=Math.max(.06,spread*2,((spyNbbo.bid+spyNbbo.ask)/2)*.00012);
    suspicious=price<spyNbbo.bid-buffer||price>spyNbbo.ask+buffer;
  }
  if(Number.isFinite(reference)&&reference>0){
    const jumpLimit=Math.max(.35,reference*.00075);
    if(Math.abs(price-reference)>jumpLimit)suspicious=true;
  }
  if(!suspicious){spyOutlierCandidate=null;return price;}

  const confirmTolerance=Math.max(.08,price*.00015);
  const repeated=spyOutlierCandidate&&ts-spyOutlierCandidate.ts<=1800&&Math.abs(price-spyOutlierCandidate.price)<=confirmTolerance;
  if(repeated){spyOutlierCandidate=null;return price;}
  spyOutlierCandidate={price,ts};
  rejectedSpyTicks++;
  return null;
}

// ── WebSocket — real-time trade stream ────────────────────────────────────────
function connectSpyWS(){
    return;
}

function disconnectSpyWS(){
    return;
}

// ── Entitlement watchdog: warn if auth succeeds but no trades arrive during market hours ────
let lastSpyTradeTs   = 0;
let wsRealtimeConfirmed = false;
let wsFreshTimer     = null;
function isMarketHours(){
  const now = new Date();
  const et  = new Date(now.toLocaleString("en-US",{timeZone:"America/New_York"}));
  const day = et.getDay(); // 0=Sun, 6=Sat
  if(day === 0 || day === 6) return false;
  const mins = et.getHours()*60 + et.getMinutes();
  return mins >= 570 && mins < 960; // 9:30 to 16:00 ET
}
function startWsFreshnessWatch(){
  stopWsFreshnessWatch();
  lastSpyTradeTs = Date.now();
  wsRealtimeConfirmed = false;
  wsFreshTimer = setInterval(() => {
    if(!wsAlive) return;
    if(wsRealtimeConfirmed) return; // once confirmed, stop warning
    const gap = (Date.now() - lastSpyTradeTs) / 1000;
    if(isMarketHours() && gap > 60){
      // Auth succeeded but no SPY trades in a full minute during market hours — almost certainly a plan issue
      const s = document.getElementById("spy-src");
      if(s){
        s.textContent = "⚠ ws quiet — key may lack real-time stocks";
        s.style.color = "var(--amber)";
      }
    }
  }, 10000);
}
function stopWsFreshnessWatch(){
  if(wsFreshTimer){ clearInterval(wsFreshTimer); wsFreshTimer=null; }
}

// ── Polygon REST price poll — 2s, works from any origin, no CORS issues ───────
// Runs whenever WS isn't delivering fresh trades (within the last 15s).
// This catches the "auth passed but no entitlement" case where WS is technically
// connected but silently receiving nothing.
let spyPollTimer = null;
let _spyRest403Logged = false;
async function pollSpyPrice(){
  if(SIM_MODE || !API_KEY) return;
  // Only skip REST when WS is demonstrably delivering fresh trade data.
  // wsAlive alone isn't enough — auth can succeed with no entitlement.
  const wsFresh = wsRealtimeConfirmed && (Date.now() - lastSpyTradeTs) < 15000;
  if(wsFresh) return;
  try{
    const sj = await pg("/v2/snapshot/locale/us/markets/stocks/tickers/SPY");
    const sp  = sj?.ticker?.day?.c ?? sj?.ticker?.lastTrade?.p ?? null;
    const pv  = sj?.ticker?.prevDay?.c ?? null;
    if(pv && !spyPrevClose) spyPrevClose = +Number(pv).toFixed(2);
    if(sp) applySpyPrice(+Number(sp).toFixed(2), "rest");
  }catch(e){
    // 403 on stocks snapshot = key lacks real-time stocks entitlement.
    // Log it once so you can see it in DevTools console. The options-chain
    // derived price (see fetchAll) will still update SPY every 3s.
    if(e?.status === 403 && !_spyRest403Logged){
      _spyRest403Logged = true;
      console.warn("[SPY REST] 403 — API key lacks stocks entitlement. Using options-chain derived price as fallback.");
      const s = document.getElementById("spy-src");
      if(s){ s.textContent = "options-chain (no stocks plan)"; s.style.color = "var(--amber)"; }
    }
  }
}
function startSpyPoll(){ return; }
function stopSpyPoll(){ clearInterval(spyPollTimer); }

setChartFlowMinPremium(chartFlowMinPremium,true);
syncTradingChartModeUI();
if(CHART_WINDOW_MODE){
  initChartWindowMode();
}else{
  window.addEventListener("message",handleChartWindowMessage);
  initExpirySelector();
  initPressureContinuity();
  loadTape();
  startTapeRetentionWatch();
  document.addEventListener("visibilitychange",()=>{if(!document.hidden){expireFlowTape(true);paintStrikeVolumeChart();}});
  window.addEventListener("focus",()=>expireFlowTape(true));
  initChartFlowArchive();
  clearInterval(chartReconcileTimer);
  chartReconcileTimer=setInterval(reconcileFinalizedTradingCandles,60000);
  setTimeout(reconcileFinalizedTradingCandles,15000);

  if(true){
    hideGate();
    // Initialize WS range UI to stored value
    const rangeInp = document.getElementById("ws-range-input");
    const rangeAll = document.getElementById("ws-range-all");
    if(rangeInp){
      if(wsRangeDollars === 0){ rangeInp.value = ""; if(rangeAll) rangeAll.classList.add("on"); }
      else { rangeInp.value = wsRangeDollars; }
    }
    fetchAll();                                    // full chain on load
    connectSpyWS();                                // real-time SPY price via WS
    startSpyPoll();                                // 2s Polygon REST fallback
    if(MASSIVE_KEY) connectMassiveWS();            // real-time options tape via massive.com WS
    arTimer=setInterval(fetchAll,3000);             // full chain every 3s
  }

  wsAlive = false; 
  massiveAlive = false;

  const mainDash = document.getElementById("main");
  if(mainDash) mainDash.classList.add("on");

  fetchAll(); 

  arTimer = setInterval(fetchAll, 10000); 

  document.addEventListener("DOMContentLoaded",()=>{
    initTapePremiumFilter();
    const status=document.getElementById("tape-status-filter"); if(status) status.value=tapeStatusFilter;
    renderFlowTape();
  });
  
  window.addEventListener("pagehide",()=>{clearInterval(chartReconcileTimer);persistTape();persistChartFlowArchive();});
  window.addEventListener("beforeunload",persistTape);
}