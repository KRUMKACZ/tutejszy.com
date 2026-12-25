(() => {
    if (!window.HTMLDialogElement?.prototype.showModal) return;
    const fields = document.querySelectorAll('.date-field input');
    if (!fields.length) return;
    const dialog = document.createElement('dialog');
    dialog.className = 'studio-calendar';
    dialog.setAttribute('aria-labelledby', 'calendar-title');
    dialog.innerHTML = `
        <header><strong id="calendar-title"></strong><button type="button" aria-label="Zamknij">×</button></header>
        <div class="cal-month"><button type="button" aria-label="Poprzedni miesiąc">‹</button>
            <strong aria-live="polite"></strong><button type="button" aria-label="Następny miesiąc">›</button></div>
        <div class="cal-week" aria-hidden="true"><span>Pn</span><span>Wt</span><span>Śr</span><span>Cz</span><span>Pt</span><span>So</span><span>Nd</span></div>
        <div class="cal-days" role="group" aria-label="Dni miesiąca"></div>
        <div class="cal-shortcuts"><button>Dziś</button><button>Jutro</button><button>Za tydzień</button></div>
        <div class="cal-time"><span>Warszawa</span><select aria-label="Godzina"></select> : <select aria-label="Minuty"></select></div>
        <footer><button>Wyczyść</button><button class="primary">Zastosuj</button></footer>`;
    document.body.append(dialog);
    const [close, prev, next, today, tomorrow, week, clear, apply] = dialog.querySelectorAll('button');
    const [hour, minute] = dialog.querySelectorAll('select');
    const days = dialog.querySelector('.cal-days');
    const pad = n => String(n).padStart(2,'0');
    for (const [select, count] of [[hour,24],[minute,60]]) {
        for (let i=0; i<count; i++) select.add(new Option(pad(i),pad(i)));
    }
    // Calendar arithmetic uses civil dates, independent of the device's time zone.
    const date = iso => new Date(iso+'T00:00:00Z');
    const iso = d => d.toISOString().slice(0,10);
    const shift = (d,n) => new Date(d.getTime()+n*86400000);
    const monthName = new Intl.DateTimeFormat('pl-PL',{month:'long',year:'numeric',timeZone:'UTC'});
    const dayName = new Intl.DateTimeFormat('pl-PL',{dateStyle:'full',timeZone:'UTC'});
    const warsaw = new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Warsaw',dateStyle:'short',timeStyle:'short'});
    let input, cursor, chosen, now, timed;
    function draw(d, focus=true) {
        if (d.getUTCFullYear()<1 || d.getUTCFullYear()>9999) return;
        cursor=d;
        apply.textContent='Wybierz '+chosen.split('-').reverse().join('.');
        dialog.querySelector('.cal-month strong').textContent=monthName.format(d);
        days.replaceChildren();
        const first=date(iso(d).slice(0,8)+'01');
        for (let day=first;day.getUTCMonth()===d.getUTCMonth();day=shift(day,1)) {
            const b=document.createElement('button');
            b.textContent=day.getUTCDate();
            if(day===first)b.style.gridColumnStart=(day.getUTCDay()+6)%7+1;
            b.setAttribute('aria-label',dayName.format(day));
            b.setAttribute('aria-pressed',String(iso(day)===chosen));
            if(iso(day)===now)b.setAttribute('aria-current','date');
            b.tabIndex=iso(day)===iso(d)?0:-1;
            b.onclick=()=>choose(day);
            days.append(b);
        }
        if(focus)days.querySelector('[tabindex="0"]').focus({preventScroll:true});
    }
    function choose(day) {
        chosen=iso(day);
        draw(day);
    }
    function month(step, focus) {
        const d=new Date(cursor);
        d.setUTCDate(1);
        d.setUTCMonth(d.getUTCMonth()+step);
        const end=new Date(d);
        end.setUTCMonth(end.getUTCMonth()+1,0);
        d.setUTCDate(Math.min(cursor.getUTCDate(),end.getUTCDate()));
        draw(d,focus);
    }
    days.onkeydown=e=>{
        const offset={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7}[e.key];
        if(offset)draw(shift(cursor,offset));
        else if(e.key==='PageUp'||e.key==='PageDown')month(e.key==='PageUp'?-1:1,true);
        else return;
        e.preventDefault();
    };
    prev.onclick=()=>month(-1,false);
    next.onclick=()=>month(1,false);
    [today,tomorrow,week].forEach((btn,i)=>btn.onclick=()=>choose(shift(date(now),[0,1,7][i])));
    function commit(value) {
        input.value=value;
        for(const type of ['input','change'])input.dispatchEvent(new Event(type,{bubbles:true}));
        dialog.close();
    }
    clear.onclick=()=>commit('');
    close.onclick=()=>dialog.close();
    apply.onclick=()=>commit(chosen+(timed?'T'+hour.value+':'+minute.value:''));
    for(const field of fields) {
        const button=document.createElement('button');
        button.type='button';
        button.className='cal-open';
        button.setAttribute('aria-haspopup','dialog');
        button.setAttribute('aria-label','Otwórz kalendarz — '+field.labels[0].textContent);
        button.innerHTML='<svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v5m10-5v5M3 11h18m-14 5h4"/></svg>';
        button.onclick=()=>{
            input=field;
            timed=input.type==='datetime-local';
            const local=warsaw.format(new Date());
            now=local.slice(0,10);
            chosen=input.value.slice(0,10)||now;
            const time=input.value.slice(11)||local.slice(-5);
            hour.value=time.slice(0,2);minute.value=time.slice(3,5);
            dialog.querySelector('.cal-time').hidden=!timed;
            dialog.querySelector('header strong').textContent=input.labels[0].textContent;
            draw(date(chosen),false);
            dialog.showModal();
            days.querySelector('[tabindex="0"]').focus();
        };
        field.after(button);
        field.parentNode.classList.add('with-calendar');
    }
})();
