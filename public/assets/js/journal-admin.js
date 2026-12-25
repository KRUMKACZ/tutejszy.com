(()=>{
    const $=id=>document.getElementById('j-'+id);
    let {posts,images,products,types,csrf,remaining}=JSON.parse(document.getElementById('journal-data').textContent);
    const dialog=$('dialog'), form=$('form'), field=name=>form.elements.namedItem(name);
    let id=0, version=0, dirty=false, busy=false, changes=0, autoSlug=true;
    let generation=0, draftKey='', pending=false, last=-1, saved=false;
    let expires=Date.now()+remaining*1000;
    const prefix='tutejszy.journal.';
    const message=(text,state='info')=>{
        $('message').dataset.tone=state;
        $('message').textContent=text;
    };
    function backup(){
        if(!dirty)return true;
        try{
            sessionStorage.setItem(draftKey,JSON.stringify({id,version,data:serialize(),stamp:Date.now()}));
            return true;
        }catch{return false;}
    }
    function mark(){
        dirty=true;changes++;
        if(backup())message(id?'Niezapisane zmiany':'Szkic tylko w tej karcie','pending');
        else message('Brak kopii lokalnej. Zapisz wpis przed zamknięciem.','error');
    }
    function drafts(){
        const list=$('drafts');
        list.replaceChildren();
        try{
            for(const key of Object.keys(sessionStorage).filter(k=>k.startsWith(prefix))){
                const item=JSON.parse(sessionStorage.getItem(key));
                const data=JSON.parse(item.data);
                const row=el('div');
                row.append(el('strong',data.title||'Bez tytułu'),el('span',localDate(item.stamp/1000).replace('T',' ')));
                button(row,'Przywróć wersję roboczą',()=>{
                    if(item.id && posts[item.id]?.version!==item.version){
                        if(!confirm('Wpis zmienił się lub został usunięty. Otworzyć jako nowy szkic?'))return;
                        open(data,true,key);
                    }else open({...data,id:item.id,version:item.version},false,key);
                });
                button(row,'Usuń kopię z karty',()=>{
                    if(confirm('Usunąć lokalną kopię?')){sessionStorage.removeItem(key);drafts();}
                });
                list.append(row);
            }
        }catch{list.textContent='Pamięć karty niedostępna.';}
    }
    function checkSession(){
        if(!dialog.open || expires-Date.now()>120000)return;
        $('session').hidden=false;
        $('warning').textContent=Date.now()>=expires?'Sesja wygasła. Zaloguj się w nowej karcie.':'Sesja wygaśnie za mniej niż 2 minuty. Zapisz wpis.';
    }
    setInterval(checkSession,10000);
    $('retry').onclick=async()=>{
        if(busy)return;
        try{
            const res=await fetch('/admin/?editor-session=1',{cache:'no-store'});
            if(!res.ok)throw Error();
            const session=await res.json();
            csrf=session.csrf;expires=Date.now()+session.remaining*1000;
            document.querySelectorAll('input[name=csrf]').forEach(n=>n.value=csrf);
            $('session').hidden=true;
            if(dirty)form.requestSubmit();
            else message('Sesja aktywna','ok');
        }catch{message('Sprawdź połączenie i zaloguj się w nowej karcie.','error');}
    };
    async function send(action,fields={}){
        const body=new FormData();
        Object.entries({csrf,id,version,action:'journal-'+action,...fields}).forEach(([k,v])=>body.set(k,v));
        const res=await fetch('/admin/',{method:'POST',body});
        if(res.status===403){expires=0;checkSession();}
        if(!res.headers.get('content-type')?.includes('application/json')) throw Error('Sprawdź sesję. Otwórz panel w nowej karcie.');
        const result=await res.json();
        if(!res.ok) throw Error(result.error);
        return result;
    }
    const el=(tag,text='')=>{const n=document.createElement(tag);n.textContent=text;return n;};
    function button(container,text,fn){
        const b=el('button',text);b.type='button';b.onclick=fn;container.append(b);
    }
    function options(select,map,selected=[]){
        select.replaceChildren();
        for(const [key,name] of Object.entries(map)) select.add(new Option(name,key,false,selected.map(String).includes(key)));
    }
    const names=()=>Object.fromEntries(images.map(x=>[x,x.includes('/journal/')?'Dziennik '+(Number(x.split('/').pop().split('.')[0])+1):x.split('/').pop()]));
    const multi=s=>Array.from(s.selectedOptions,o=>o.value);
    options($('type'),types);
    function block(data,after=null){
        const type=data.type, box=el('div'),tools=el('div');
        box.className='j-block';tools.className='j-tools';box.append(tools);
        tools.append(el('strong',types[type]));
        button(tools,'↑',()=>{if(box.previousElementSibling){box.previousElementSibling.before(box);mark();}});
        button(tools,'↓',()=>{if(box.nextElementSibling){box.nextElementSibling.after(box);mark();}});
        button(tools,'Kopiuj',()=>{block(box.read(),box);mark();});
        button(tools,'Usuń',()=>{if(confirm('Usunąć blok?')){box.remove();mark();}});
        let input=el('textarea');
        input.rows=type==='text'?5:2;
        const photos=el('div');
        if(['image','gallery','compare'].includes(type)){
            const addPhoto=src=>{
                const line=el('div'),select=el('select'),img=el('img');
                line.className='j-tools';select.className='j-image';select.setAttribute('aria-label','Zdjęcie');
                options(select,names(),[src]);img.src=select.value;
                select.onchange=()=>img.src=select.value;
                line.append(select,img);photos.append(line);
                if(type==='gallery') button(line,'Usuń zdjęcie',()=>{line.remove();mark();});
            };
            const list=data.files?.length?data.files:(type==='compare'?[images[0],images[1]]:[images[0]]);
            list.forEach(addPhoto);box.append(photos);
            if(type==='gallery') button(box,'Dodaj zdjęcie',()=>{if(photos.children.length<12){addPhoto(images[0]);mark();}});
            input.placeholder='Podpis pod zdjęciem';
        } else if(type==='product'){
            input=el('select');options(input,products,[data.text]);
        } else if(type==='video') input.placeholder='/assets/video/demo.mp4';
        else if(['list','ordered'].includes(type)) input.placeholder='Każdy punkt w nowym wierszu';
        else if(type==='h2'||type==='h3') input.className='j-large';
        else {
            const bar=el('div');bar.className='j-tools';box.append(bar);
            for(const [label,start,end] of [['Pogrubienie','**','**'],['Kursywa','*','*'],['Link','[','](https://)']]){
                button(bar,label,()=>{
                    const a=input.selectionStart,b=input.selectionEnd;
                    input.setRangeText(start+(input.value.slice(a,b)||'tekst')+end,a,b,'end');
                    input.focus();mark();
                });
            }
        }
        input.setAttribute('aria-label',types[type]);
        if(data.text)input.value=data.text;
        box.append(input);
        box.read=()=>({type,text:input.value,files:Array.from(photos.querySelectorAll('select'),s=>s.value)});
        if(after)after.after(box);else $('blocks').append(box);
        return input;
    }
    function serialize(){
        const data={};
        for(const k of ['title','slug','category','state','when','excerpt','alt','cover','seoTitle','seoDescription','seoImage'])data[k]=field(k).value;
        for(const k of ['home','featured','noindex'])data[k]=field(k).checked;
        for(const k of ['products','related'])data[k]=multi(field(k));
        data.blocks=Array.from($('blocks').children,b=>b.read());
        return JSON.stringify(data);
    }
    const localDate=stamp=>new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Warsaw',dateStyle:'short',timeStyle:'short'}).format(new Date(stamp*1000)).replace(' ','T');
    function fill(p){
        form.reset();
        for(const k of ['title','slug','category','state','excerpt','alt','seoTitle','seoDescription'])if(p[k])field(k).value=p[k];
        field('when').value=p.when??(p.date?localDate(p.date):'');
        autoSlug=!p.slug;
        for(const k of ['home','featured','noindex'])field(k).checked=!!p[k];
        options(field('seoImage'),{'':'Okładka',...names()},[p.seoImage||'']);
        options(field('cover'),names(),[p.cover]);
        $('cover').src=field('cover').value;
        form.dispatchEvent(new Event('studio-seo'));
        options(field('products'),products,p.products||[]);
        options(field('related'),Object.fromEntries(Object.values(posts).filter(x=>x.id!==id&&(!x.trashedAt||p.related?.includes(String(x.id)))).map(x=>[x.id,x.title])),p.related||[]);
        $('blocks').replaceChildren();(p.blocks||[{type:'text'}]).forEach(b=>block(b));
    }
    async function open(p={},copy=false,key=''){
        const active=++generation;
        draftKey=key||prefix+Date.now()+'-'+Math.random().toString(36).slice(2);
        last=-1;saved=false;pending=false;
        id=copy?0:p.id||0;version=copy?0:p.version||0;
        fill(copy?{...p,title:p.title+' (kopia)',slug:'',state:'draft',date:0,home:false,featured:false}:p);
        dirty=false;$('message').textContent='';$('history').replaceChildren();
        dialog.showModal();form.scrollTop=0;
        $('session').hidden=true;checkSession();
        if(key||copy)mark();
        try{
            const {recovery,history}=await send('history');
            if(active!==generation)return;
            const restore=(label,json)=>button($('history'),label,()=>{
                if(!busy && (!dirty||confirm('Zastąpić bieżącą treść?'))){fill(JSON.parse(json));mark();form.scrollTop=0;}
            });
            if(recovery){restore('Odzyskaj automatyczny zapis',recovery);if(!dirty)message('Dostępny zapis w historii');}
            for(const item of history)restore(localDate(item.stamp)+' · '+JSON.parse(item.payload).title,item.payload);
            if(!recovery&&!history.length)$('history').textContent='Brak poprzednich wersji.';
        }catch(e){if(active===generation && !dirty)message(e.message,'error');}
    }
    const rows=Array.from(document.querySelectorAll('#journal .j-row'));
    const tabs=Array.from($('tabs').querySelectorAll('button'));
    const box=row=>row.querySelector('input[type=checkbox]');
    let state='';
    try { state=sessionStorage.getItem('journal-filter')||''; } catch { /* Optional tab preference */ }
    if(!tabs.some(t=>t.dataset.state===state))state='';
    const selected=()=>rows.filter(r=>!r.hidden&&box(r).checked);
    function summary(){
        const count=selected().length, visible=rows.filter(r=>!r.hidden).length;
        $('all').checked=!!visible&&count===visible;
        $('all').indeterminate=count>0&&count<visible;
        $('all').disabled=!visible;
        $('apply').disabled=!count;
        $('status').textContent=visible?'Wpisy: '+visible+' · Zaznaczono: '+count:'Brak wpisów w tym widoku.';
    }
    function filter(){
        const trash=state==='trash';
        for(const t of tabs)t.setAttribute('aria-pressed',String(t.dataset.state===state));
        for(const row of rows){
            const p=posts[row.dataset.id];
            row.hidden=!!p.trashedAt!==trash || (!trash&&!!state&&p.state!==state)
                || !p.title.toLowerCase().includes($('search').value.trim().toLowerCase())
                || !!($('cat').value&&p.category!==$('cat').value);
            if(row.hidden)box(row).checked=false;
        }
        for(const option of $('op').options)option.hidden=['restore','purge'].includes(option.value)!==trash;
        $('op').value=trash?'restore':'archive';
        $('target').hidden=true;
        $('empty').hidden=!trash||!!$('search').value||!!$('cat').value||!rows.some(r=>!r.hidden);
        summary();
    }
    async function batch(operation,list){
        if(!list.length||busy)return;
        const names={trash:'Przenieść do kosza',restore:'Przywrócić jako szkic',purge:'Trwale usunąć wraz z historią i adresami',publish:'Opublikować teraz',archive:'Zarchiwizować',category:'Zmienić kategorię'};
        const what=list.length===1?'„'+posts[list[0].dataset.id].title+'”':'wybrane wpisy ('+list.length+')';
        if(!confirm(names[operation]+' '+what+'?'+(operation==='purge'?' Tej operacji nie można cofnąć.':'')))return;
        const items=Object.fromEntries(list.map(r=>[r.dataset.id,posts[r.dataset.id].version]));
        busy=true;
        try{
            await send('batch',{id:0,items:JSON.stringify(items),operation,category:$('target').value,confirm:operation==='purge'?'USUN':''});
            try { sessionStorage.setItem('journal-filter',operation==='restore'?'draft':state); } catch { /* Optional */ }
            location.hash='journal';location.reload();
        }catch(e){$('status').textContent=e.message;busy=false;}
    }
    for(const row of rows){
        const p=posts[row.dataset.id];
        if(!p.trashedAt){
            row.querySelector('[data-edit]').onclick=()=>open(p);
            row.querySelector('[data-copy]').onclick=()=>open(p,true);
        }
        box(row).onchange=summary;
        for(const b of row.querySelectorAll('[data-op]'))b.onclick=()=>batch(b.dataset.op,[row]);
    }
    for(const t of tabs)t.onclick=()=>{state=t.dataset.state;filter();};
    $('op').onchange=()=>$('target').hidden=$('op').value!=='category';
    $('all').onchange=()=>{for(const r of rows)box(r).checked=!r.hidden&&$('all').checked;summary();};
    $('apply').onclick=()=>batch($('op').value,selected());
    $('empty').onclick=()=>batch('purge',rows.filter(r=>!r.hidden));
    for(const key of ['search','cat'])$(key).oninput=filter;
    try { sessionStorage.removeItem('journal-filter'); } catch { /* Optional */ }
    filter();
    drafts();
    $('new').onclick=()=>open();
    $('add').onclick=()=>{block({type:$('type').value}).focus();mark();};
    field('cover').onchange=()=>$('cover').src=field('cover').value;
    field('slug').oninput=()=>autoSlug=!field('slug').value;
    field('title').oninput=()=>{
        if(autoSlug)field('slug').value=field('title').value.toLowerCase().replaceAll('ł','l').normalize('NFD').replace(/\p{M}/gu,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,110);
    };
    $('file').onchange=async()=>{
        if(!$('file').files.length)return;
        try{
            const {url}=await send('upload',{photo:$('file').files[0]});
            images.unshift(url);
            for(const select of [field('cover'),field('seoImage'),...form.querySelectorAll('.j-image')])select.add(new Option(url.split('/').pop(),url),0);
            $('message').textContent='Dodano zdjęcie na początek listy.';
        }catch(e){$('message').textContent=e.message;}
        $('file').value='';
    };
    form.oninput=mark;
    function finish(){
        try{sessionStorage.setItem('journal-scroll',String(window.scrollY));}catch{}
        location.hash='journal';location.reload();
    }
    try{
        const y=sessionStorage.getItem('journal-scroll');
        sessionStorage.removeItem('journal-scroll');
        if(y!==null && location.hash==='#journal'){
            const notice=el('div','Zapisano wpis · '+localDate(Date.now()/1000).slice(-5));
            notice.className='notice notice-success';
            notice.setAttribute('role','status');
            $('drafts').before(notice);
            window.addEventListener('load',()=>requestAnimationFrame(()=>window.scrollTo(0,Number(y))));
        }
    }catch{}
    $('close').onclick=()=>{
        if(busy)return;
        if(dirty && !confirm(backup()?'Zamknąć i zachować wersję w tej karcie?':'Brak kopii. Zamknąć i utracić zmiany?'))return;
        dirty=false;generation++;dialog.close();drafts();
        if(saved)finish();
    };
    dialog.oncancel=e=>{e.preventDefault();$('close').click();};
    window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
    async function save(auto){
        if(busy){
            if(!auto){pending=true;message('Zapis w kolejce…','pending');}
            return;
        }
        busy=true;
        const current=changes;
        form.setAttribute('aria-busy','true');
        try{
            const data=serialize();
            message('Zapisywanie…','pending');
            const result=await send(auto?'auto':'save',{data});
            last=current;
            if(!auto){
                id=result.id;version=result.version;saved=true;
                if(current===changes){
                    dirty=false;pending=false;
                    try{sessionStorage.removeItem(draftKey);}catch{}
                    finish();
                    return;
                }
                backup();
            }
            if(current!==changes)message('Nowsze zmiany czekają na zapis','pending');
            else message('Kopia na serwerze · '+localDate(Date.now()/1000).slice(-5),'ok');
        }catch(e){
            const copy=backup();
            const offline=e instanceof TypeError;
            if(offline){$('session').hidden=false;$('warning').textContent='Po odzyskaniu połączenia ponów zapis.';}
            message((offline?'Brak połączenia.':e.message)+(copy&&dirty?' Kopia w tej karcie.':''),'error');
            pending=false;
        }finally{
            busy=false;form.removeAttribute('aria-busy');
            if(pending){pending=false;form.requestSubmit();}
        }
    }
    setInterval(()=>{
        if(!dialog.open || !dirty || last===changes || busy || Date.now()>=expires)return;
        if(id)save(true);
        else if(backup()){last=changes;message('Kopia w tej karcie · '+localDate(Date.now()/1000).slice(-5),'ok');}
    },30000);
    form.onsubmit=event=>{event.preventDefault();save(false);};
    dialog.addEventListener('keydown',event=>{
        if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='s'){
            event.preventDefault();
            if(!event.repeat)form.requestSubmit();
        }
    });
    $('rubric').onsubmit=async event=>{
        event.preventDefault();
        try{await send('category',Object.fromEntries(new FormData(event.target)));location.hash='journal';location.reload();}
        catch(e){$('status').textContent=e.message;}
    };
    $('home').onchange=async event=>{
        const checkbox=event.target;
        try{await send('home',{show:checkbox.checked?'1':'0'});$('status').textContent='Ustawienie zapisane.';}
        catch(e){checkbox.checked=!checkbox.checked;$('status').textContent=e.message;}
    };
})();
