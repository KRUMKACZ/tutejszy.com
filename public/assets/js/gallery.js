(() => {
    const fallback = image => {
        if (image.src.startsWith('https://images.unsplash.com/')) {
            image.src='/assets/images/gallery/'+(image.src.includes('1603636489554')?'7':'1')+'.webp';
        }
    };
    document.addEventListener('error',event=>{
        if(event.target instanceof HTMLImageElement) fallback(event.target);
    },true);
    for(const image of document.images) if(image.complete && !image.naturalWidth) fallback(image);
    const dialog=document.querySelector('#viewer');
    if(!dialog?.showModal) return;
    const links=[...document.querySelectorAll('[data-gallery] a')];
    const image=dialog.querySelector('img'), frame=image.parentNode;
    const control=name=>dialog.querySelector('[data-'+name+']');
    let index=0, start=null;
    const zoom=enabled=>{
        frame.classList.toggle('zoom',enabled);
        control('zoom').textContent=enabled?'Pomniejsz':'Powiększ';
        frame.scrollTo(0,0);
    };
    const show=n=>{
        index=(n+links.length)%links.length;
        zoom(false);
        image.src=links[index].href;
        image.alt=links[index].querySelector('img').alt;
        dialog.querySelector('output').value=(index+1)+' / '+links.length;
    };
    links.forEach((link,n)=>link.addEventListener('click',event=>{
        if(event.ctrlKey||event.metaKey||event.shiftKey) return;
        event.preventDefault();show(n);dialog.showModal();
    }));
    control('close').onclick=()=>dialog.close();
    control('next').hidden=control('prev').hidden=links.length<2;
    control('next').onclick=()=>show(index+1);
    control('prev').onclick=()=>show(index-1);
    control('zoom').onclick=()=>zoom(!frame.classList.contains('zoom'));
    dialog.onkeydown=event=>{
        if(event.key==='ArrowRight') show(index+1);
        if(event.key==='ArrowLeft') show(index-1);
    };
    frame.ontouchstart=event=>start=event.touches.length===1?event.touches[0]:null;
    frame.ontouchend=event=>{
        if(!start||frame.classList.contains('zoom')) return;
        const end=event.changedTouches[0], dx=end.clientX-start.clientX;
        if(Math.abs(dx)>50 && Math.abs(dx)>Math.abs(end.clientY-start.clientY)) show(index+(dx<0?1:-1));
        start=null;
    };
})();
