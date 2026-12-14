/* Local TXT/paste intake. The existing workspace owns persistence. */
(function(root){
  'use strict';
  const maxBytes=128*1024, maxLyrics=25000;
  let dialog;
  async function readFile(file){
    if(!file || !/\.txt$/iu.test(file.name)) throw Error('Выбери текстовый файл .txt.');
    if(file.size>maxBytes) throw Error('TXT слишком большой. Максимум 128 КБ.');
    const bytes=new Uint8Array(await file.arrayBuffer());
    const encoding=bytes[0]===0xff&&bytes[1]===0xfe?'utf-16le':bytes[0]===0xfe&&bytes[1]===0xff?'utf-16be':'utf-8';
    let value;
    try{value=new TextDecoder(encoding,{fatal:true}).decode(bytes);}
    catch{throw Error('Не удалось прочитать TXT. Сохрани его как UTF-8 и попробуй снова.');}
    value=value.replace(/\r\n?/g,'\n');
    if(value.includes('\0')||!value.trim())throw Error('В файле нет обычного текста.');
    if(value.length>maxLyrics)throw Error('В Lyrics можно сохранить до 25 000 символов. TXT не был обрезан.');
    return value;
  }
  function build(){
    const el=document.createElement('dialog');
    el.id='sb-lyrics-import';
    el.setAttribute('aria-labelledby','sb-lyrics-import-title');
    el.innerHTML=`
      <header class="sb-li-head">
        <div><p class="sub">Личная библиотека</p><h2 id="sb-lyrics-import-title">Импорт текста песни</h2></div>
        <button type="button" class="btn ghost small" data-li-close aria-label="Закрыть импорт">×</button>
      </header>
      <form novalidate>
        <p class="sb-li-intro">Вставь готовый текст целиком или перетащи TXT. Сохраним куплеты, вокальные теги, ударения и пустые строки как есть.</p>
        <div class="form-grid">
          <div class="field"><label for="sb-li-title">Название песни</label><input id="sb-li-title" name="title" maxlength="100" required autofocus></div>
          <div class="field"><label for="sb-li-genre">Жанр</label><select id="sb-li-genre" name="genre"></select></div>
        </div>
        <div class="field">
          <label for="sb-li-lyrics">Lyrics с тегами</label>
          <div class="sb-li-drop">
            <textarea id="sb-li-lyrics" name="sunoLyrics" required rows="8" aria-describedby="sb-li-lyrics-hint" placeholder="[Verse 1 — soft male vocal]&#10;Первая строка…&#10;&#10;[Chorus — layered harmonies]&#10;Строка припева…"></textarea>
            <div class="sb-li-file-row"><button type="button" class="btn ghost small" data-li-choose>Выбрать TXT</button><span id="sb-li-lyrics-hint" class="sub">или перетащи файл сюда</span><span class="sub" data-li-count></span></div>
            <input type="file" accept=".txt,text/plain" data-li-file hidden>
          </div>
        </div>
        <details>
          <summary>Добавить Style и чистый текст (необязательно)</summary>
          <div class="field"><label for="sb-li-style">Style для Suno</label><textarea id="sb-li-style" name="sunoStyle" rows="3" placeholder="Жанр, вокал и звучание"></textarea><span class="sub" data-li-style-count></span></div>
          <div class="field"><label for="sb-li-clean">Чистый текст без тегов</label><textarea id="sb-li-clean" name="lyrics" rows="5" placeholder="Для анализа текста или публикации; теги не удаляются автоматически"></textarea></div>
        </details>
        <p data-li-error role="alert" hidden></p>
        <div class="sb-li-actions">
          <span class="sub">Текст хранится локально в «Моих идеях».</span>
          <button type="submit" class="btn primary">Сохранить в «Мои идеи»</button>
        </div>
      </form>`;
    document.body.append(el);
    return el;
  }
  function open({genres,genre,save,opener}){
    dialog ||= build();
    if(dialog.open)return;
    const el=dialog, form=el.querySelector('form'), error=el.querySelector('[data-li-error]');
    const title=form.elements.title, field=form.elements.sunoLyrics, style=form.elements.sunoStyle, file=el.querySelector('[data-li-file]');
    const drop=el.querySelector('.sb-li-drop'), choose=el.querySelector('[data-li-choose]');
    const submit=form.querySelector('[type="submit"]'), extra=form.querySelector('details');
    const controller=new AbortController(), options={signal:controller.signal};
    form.reset(); extra.open=false; error.hidden=true; error.textContent=''; file.value=''; submit.disabled=false;
    form.elements.genre.replaceChildren(...genres.map(item=>new Option(item.name,item.id)));
    form.elements.genre.value=genre;
    if(form.elements.genre.selectedIndex<0)form.elements.genre.selectedIndex=0;
    let operation=0;
    const fail=message=>{error.textContent=message;error.hidden=false;};
    function count(){
      el.querySelector('[data-li-count]').textContent=`${field.value.length.toLocaleString('ru')} / 25 000`;
      el.querySelector('[data-li-style-count]').textContent=`${style.value.length.toLocaleString('ru')} / 1 000 символов`;
    }
    function focus(fieldToFocus){if(extra.contains(fieldToFocus))extra.open=true;fieldToFocus.focus();}
    async function acceptList(files){
      const id=++operation;
      submit.disabled=false;
      if(files.length!==1){fail('Перетащи один файл .txt за раз.');return;}
      const source=files[0], before=field.value;
      submit.disabled=true;
      try{
        const value=await readFile(source);
        if(controller.signal.aborted||id!==operation)return;
        if(field.value!==before){fail('Текст был изменён, поэтому файл не заменил текущий черновик.');return;}
        if(before.trim()&&before!==value&&!root.confirm('Заменить текст в форме содержимым TXT?'))return;
        field.value=value;
        if(!title.value.trim())title.value=source.name.replace(/\.txt$/iu,'').slice(0,100);
        error.hidden=true; count(); field.focus();
      }catch(e){if(!controller.signal.aborted&&id===operation)fail(e.message);}
      finally{if(!controller.signal.aborted&&id===operation)submit.disabled=false;}
    }
    el.querySelector('[data-li-close]').addEventListener('click',()=>el.close(),options);
    choose.addEventListener('click',()=>file.click(),options);
    file.addEventListener('change',()=>{const files=[...file.files];file.value='';if(files.length)void acceptList(files);},options);
    el.addEventListener('dragover',event=>{
      if(!event.dataTransfer?.types.includes('Files'))return;
      event.preventDefault(); event.dataTransfer.dropEffect='copy'; drop.dataset.dragging='';
    },options);
    el.addEventListener('dragleave',event=>{if(!el.contains(event.relatedTarget))delete drop.dataset.dragging;},options);
    el.addEventListener('drop',event=>{
      if(!event.dataTransfer?.files.length)return;
      event.preventDefault(); delete drop.dataset.dragging; void acceptList([...event.dataTransfer.files]);
    },options);
    form.addEventListener('input',()=>{error.hidden=true;count();},options);
    form.addEventListener('submit',event=>{
      event.preventDefault();
      if(submit.disabled)return;
      const data=Object.fromEntries(new FormData(form));
      if(!data.title.trim()){fail('Укажи название песни.');focus(title);return;}
      if(!data.sunoLyrics.trim()||data.sunoLyrics.length>maxLyrics){fail('Вставь текст Lyrics: от 1 до 25 000 символов.');focus(field);return;}
      if(data.sunoStyle.length>1000){fail('Style не должен превышать 1000 символов.');focus(style);return;}
      if(data.lyrics.length>20000){fail('Чистый текст не должен превышать 20 000 символов.');focus(form.elements.lyrics);return;}
      const result=save(data);
      if(!result?.ok){fail(result?.error||'Не удалось сохранить текст. Черновик остался в форме.');return;}
      el.close();
    },options);
    el.addEventListener('close',()=>{
      controller.abort(); delete drop.dataset.dragging;
      if(opener?.isConnected)opener.focus({preventScroll:true});
    },{once:true});
    count(); el.showModal(); el.scrollTop=0;
  }
  root.SUNOBOOM_LYRICS_IMPORT=Object.freeze({open,readFile});
})(globalThis);
