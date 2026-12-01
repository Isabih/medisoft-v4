const fs=require('fs');const D=process.argv[2];
const j=JSON.parse(fs.readFileSync(D+'/hmis_fields.json'));
const rep=fs.readFileSync(D+'/report.txt','utf8').split('\n');
const XII=+process.argv[3];
const SECT=[['II','Outpatient consultations',22,113,['Qx2g5JtPbJP']],['III','Malaria',114,138,['bJ4j4VX9jah']],['IV','Injuries',139,148,['Hw7dH152CGc']],['V','Hospitalizations',149,154,['tDXSm2SYx1t']],['VI','Surgery',155,280,['WJRCQkiAg86']],['VII','Obstetrical complications & deliveries',281,362,['tYlcT8nm9w6']],['VIII','Postnatal care',363,378,['aqglo1tZj7e']],['IX','Vaccination',379,400,['aqglo1tZj7e']],['X','Family planning',401,445,['ubFDcR1wsoI']],['XI','Laboratory',446,XII-1,['sew4R5V6yYC']],['XII','Financial section',XII,570,['d8kBFbdt3km']],['XIII','Staffing (quarterly)',571,599,['Eb94c0LrXWN']]];
const STOP=new Set('the and for with during des les pour une par sur dans other autres autre after before total number cases case of which month mois'.split(' '));
const tok=s=>(s||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z]+/g,' ').split(' ').filter(w=>w.length>=3&&!STOP.has(w));
const lines=i=>{const out=[];for(let k=SECT[i][2]-1;k<SECT[i][3];k++){out.push(rep[k]+' '+(rep[k+1]||''))}return out.map(l=>new Set(tok(l)));};
const secLines=SECT.map((s,i)=>lines(i));
const score=(label,i)=>{const t=[...new Set(tok(label.split('/')[0]))];if(!t.length)return 0;let best=0;for(const L of secLines[i]){const m=t.filter(w=>L.has(w)).length/t.length;if(m>best)best=m;}return best;};
const ccName={},cocName={};Object.entries(j.combos).forEach(([id,c])=>{ccName[id]=c.n;c.c.forEach(s=>{const [i,...n]=s.split('=');cocName[i]=n.join('=')})});
const deInfo={};Object.entries(j.meta).forEach(([ds,m])=>m.de.forEach(e=>deInfo[e[0]]={name:e[1],vt:e[2],cc:e[3],sec:e[4]}));
const dsName={};j.datasets.forEach(d=>dsName[d.id]=d.name);
// clean labels
const byDs={};j.rows.forEach(r=>(byDs[r[0]]=byDs[r[0]]||[]).push(r));
const out=[];
for(const [ds,rows] of Object.entries(byDs)){
  const labels=[...new Set(rows.map(r=>r[1]).filter(l=>!l.startsWith('(not on')))].sort((a,b)=>a.length-b.length);
  for(const r of rows){
    let onForm=!r[1].startsWith('(not on'); let label=onForm?r[1]:'';
    for(const l0 of labels){ if(l0!==label&&l0.length>3&&label.startsWith(l0+' ')){label=label.slice(l0.length).trim();} }
    const de=deInfo[r[2]]||{};
    const cand=SECT.map((s,i)=>i).filter(i=>SECT[i][4].includes(ds));
    let bi=cand[0],bs=-1; for(const i of cand){const sc=Math.max(score(label,i),score(de.name.replace(/_/g,' '),i));if(sc>bs){bs=sc;bi=i;}}
    out.push({section:SECT[bi][0],sectionName:SECT[bi][1],onForm,label,col:cocName[r[4]]||r[5],ds,dsName:dsName[ds],deId:r[2],deName:de.name,cocId:r[4],vt:de.vt,cc:ccName[de.cc],dsSection:de.sec,score:+bs.toFixed(2)});
  }
}
fs.writeFileSync(D+'/matched.json',JSON.stringify(out));
const st={};out.forEach(o=>{const k=o.section+' '+(o.score>=0.8?'Y':o.score>=0.5?'C':'N')+(o.onForm?'':' offform');st[k]=(st[k]||0)+1});console.log(st);
