const menuButton=document.querySelector('.menu-button');
const appSidebar=document.querySelector('.sidebar');
const sidebarScrim=document.querySelector('.sidebar-scrim');
function closeSidebar(){
  appSidebar?.classList.remove('open');
  sidebarScrim?.classList.remove('open');
  menuButton?.setAttribute('aria-expanded','false');
}
menuButton?.addEventListener('click',()=>{
  const opened=appSidebar?.classList.toggle('open')||false;
  sidebarScrim?.classList.toggle('open',opened);
  menuButton.setAttribute('aria-expanded',String(opened));
});
sidebarScrim?.addEventListener('click',closeSidebar);
document.querySelectorAll('.nav a').forEach(link=>link.addEventListener('click',closeSidebar));
document.addEventListener('keydown',event=>{if(event.key==='Escape')closeSidebar()});

document.querySelectorAll('[data-dialog]').forEach(button=>{
  button.addEventListener('click',()=>{
    const dialog=document.getElementById(button.dataset.dialog);
    if(dialog)dialog.showModal();
  });
});
document.querySelectorAll('[data-close]').forEach(button=>{
  button.addEventListener('click',()=>button.closest('dialog')?.close());
});

const CODE39_PATTERNS={
  '0':'nnnwwnwnn','1':'wnnwnnnnw','2':'nnwwnnnnw','3':'wnwwnnnnn','4':'nnnwwnnnw','5':'wnnwwnnnn',
  '6':'nnwwwnnnn','7':'nnnwnnwnw','8':'wnnwnnwnn','9':'nnwwnnwnn','A':'wnnnnwnnw','B':'nnwnnwnnw',
  'C':'wnwnnwnnn','D':'nnnnwwnnw','E':'wnnnwwnnn','F':'nnwnwwnnn','G':'nnnnnwwnw','H':'wnnnnwwnn',
  'I':'nnwnnwwnn','J':'nnnnwwwnn','K':'wnnnnnnww','L':'nnwnnnnww','M':'wnwnnnnwn','N':'nnnnwnnww',
  'O':'wnnnwnnwn','P':'nnwnwnnwn','Q':'nnnnnnwww','R':'wnnnnnwwn','S':'nnwnnnwwn','T':'nnnnwnwwn',
  'U':'wwnnnnnnw','V':'nwwnnnnnw','W':'wwwnnnnnn','X':'nwnnwnnnw','Y':'wwnnwnnnn','Z':'nwwnwnnnn',
  '-':'nwnnnnwnw','.':'wwnnnnwnn',' ':'nwwnnnwnn','$':'nwnwnwnnn','/':'nwnwnnnwn','+':'nwnnnwnwn',
  '%':'nnnwnwnwn','*':'nwnnwnwnn'
};

function code39Supported(value){
  return typeof value==='string' && value.length>0 && value.length<=30 && /^[A-Z0-9 .\-$\/+%]+$/.test(value);
}

const CODE39_PRINT_MAX_LENGTH=11;

function code39PatternsValid(){
  const specialSymbols=['$','/','+','%'];
  const interleave=(bars,spaces)=>[...bars].map((bar,index)=>index<4?bar+spaces[index]:bar).join('');
  const groupSpace={digits:'nwnn','A-J':'nnwn','K-T':'nnnw','U-Z':'wnnn'};
  const digitPairs=['nnwwn','wnnnw','nwnnw','wwnnn','nnwnw','wnwnn','nwwnn','nnnww','wnnwn','nwnwn'];
  const lettersAJ='ABCDEFGHIJ';
  const lettersKT='KLMNOPQRST';
  const lettersUZ='UVWXYZ';
  const digitCharacters={'1':1,'2':2,'3':3,'4':4,'5':5,'6':6,'7':7,'8':8,'9':9};
  for(const [character,pairIndex] of Object.entries(digitCharacters)){
    if(CODE39_PATTERNS[character]!==interleave(digitPairs[pairIndex],groupSpace.digits))return false;
  }
  for(let i=0;i<lettersAJ.length;i++){
    const pair=digitPairs[(i+1)%10];
    if(CODE39_PATTERNS[lettersAJ[i]]!==interleave(pair,groupSpace['A-J']))return false;
  }
  for(let i=0;i<lettersKT.length;i++){
    const pair=digitPairs[(i+1)%10];
    if(CODE39_PATTERNS[lettersKT[i]]!==interleave(pair,groupSpace['K-T']))return false;
  }
  for(let i=0;i<lettersUZ.length;i++){
    const pair=digitPairs[i+1];
    if(CODE39_PATTERNS[lettersUZ[i]]!==interleave(pair,groupSpace['U-Z']))return false;
  }
  const punctuationPairs={'-':digitPairs[7],'.':digitPairs[8],' ':digitPairs[9]};
  for(const [character,pair] of Object.entries(punctuationPairs)){
    if(CODE39_PATTERNS[character]!==interleave(pair,groupSpace['U-Z']))return false;
  }
  if(Object.keys(CODE39_PATTERNS).length!==44)return false;
  for(const [character,pattern] of Object.entries(CODE39_PATTERNS)){
    if(pattern.length!==9 || !/^[nw]+$/.test(pattern))return false;
    if(pattern.split('w').length-1!==3)return false;
    if(specialSymbols.includes(character)){
      const bars=[...pattern].filter((_,index)=>index%2===0);
      const spaces=[...pattern].filter((_,index)=>index%2===1);
      if(bars.some(element=>element!=='n') || spaces.filter(element=>element==='w').length!==3)return false;
    }else if(character!=='*'){
      const bars=[...pattern].filter((_,index)=>index%2===0);
      const spaces=[...pattern].filter((_,index)=>index%2===1);
      if(bars.filter(element=>element==='w').length!==2 || spaces.filter(element=>element==='w').length!==1)return false;
    }
  }
  return true;
}

function drawCode39(canvas,value){
  const context=canvas.getContext('2d');
  context.clearRect(0,0,canvas.width,canvas.height);
  context.fillStyle='#fffdf7';
  context.fillRect(0,0,canvas.width,canvas.height);
  if(!code39Supported(value)){
    return {ok:false,message:'Barcode tidak didukung Code 39. Gunakan 1–30 karakter A-Z, 0-9, spasi, atau - . $ / + %.'};
  }
  if(value.length>CODE39_PRINT_MAX_LENGTH){
    return {ok:false,message:'Barcode tersimpan, tetapi tidak dapat dicetak pada label 70 × 40 mm. Untuk modul yang terbaca, panjang Code 39 maksimal 11 karakter.'};
  }
  if(!code39PatternsValid())return {ok:false,message:'Pemetaan barcode Code 39 tidak valid.'};
  const encoded='*'+value+'*';
  const quietModules=10;
  const wideRatio=3;
  let units=quietModules*2;
  for(const character of encoded){
    const pattern=CODE39_PATTERNS[character];
    if(!pattern)return {ok:false,message:'Karakter barcode tidak didukung oleh Code 39.'};
    for(const symbol of pattern){
      units+=symbol==='w'?wideRatio:1;
    }
    units+=1;
  }
  units-=1;
  const pixelsPerModule=Math.min(4,(canvas.width-24)/units);
  const barWidth=pixelsPerModule;
  const wideWidth=pixelsPerModule*wideRatio;
  const renderedWidth=units*pixelsPerModule;
  let x=(canvas.width-renderedWidth)/2;
  const left=x+quietModules*pixelsPerModule;
  context.fillStyle='#18332d';
  for(let i=0;i<encoded.length;i++){
    const pattern=CODE39_PATTERNS[encoded[i]];
    let bar=true;
    for(let j=0;j<pattern.length;j++){
      const width=(pattern[j]==='w'?wideWidth:barWidth);
      if(bar)context.fillRect(Math.round(x),24,Math.ceil(width),96);
      x+=width;
      bar=!bar;
    }
    if(i<encoded.length-1)x+=barWidth;
  }
  context.textAlign='center';
  context.textBaseline='alphabetic';
  context.font='bold 22px Georgia, "Times New Roman", serif';
  context.fillText(value,canvas.width/2,140);
  return {ok:true,message:'',renderedWidth,quietWidth:quietModules*pixelsPerModule,left,pixelsPerModule};
}

document.querySelectorAll('button.label-print[data-label]').forEach(button=>{
  button.addEventListener('click',()=>{
    const item=JSON.parse(button.dataset.label);
    const barcode=item.barcode||item.code||'';
    const stock=Number(item.stock);
    const collection=document.getElementById('labelCollection');
    const template=document.getElementById('barcodeLabelTemplate');
    const batchError=document.getElementById('labelBatchError');
    const printButton=document.getElementById('printLabel');
    const countLabel=document.getElementById('labelBatchCount');
    const serialWidth=Number.isSafeInteger(stock)&&stock>0?Math.max(2,String(stock).length):2;
    collection.replaceChildren();
    batchError.hidden=true;
    batchError.textContent='';

    let message='';
    if(!Number.isSafeInteger(stock)||stock<1){
      message='Stok barang kosong; tidak ada label untuk dicetak.';
    }else{
      const lastBarcode=barcode+'-'+String(stock).padStart(serialWidth,'0');
      if(!code39Supported(barcode)){
        message='Barcode barang tidak didukung Code 39. Periksa nilai barcode pada data barang.';
      }else if(!code39Supported(lastBarcode)||lastBarcode.length>CODE39_PRINT_MAX_LENGTH){
        message='Barcode per unit melebihi batas cetak Code 39 11 karakter. Perbarui barcode barang agar label dapat dicetak.';
      }else if(!code39PatternsValid()){
        message='Pemetaan barcode Code 39 tidak valid.';
      }else{
        const generated=new Set();
        const fragment=document.createDocumentFragment();
        for(let index=1;index<=stock;index++){
          const serial=String(index).padStart(serialWidth,'0');
          const unitBarcode=barcode+'-'+serial;
          if(generated.has(unitBarcode)){
            message='Barcode unit duplikat terdeteksi; label tidak dapat dicetak.';
            break;
          }
          generated.add(unitBarcode);
          const label=template.content.firstElementChild.cloneNode(true);
          label.querySelector('[data-label-name]').textContent=item.name||'';
          label.querySelector('[data-label-unit]').textContent='KODE '+(item.code||'-')+' · UNIT '+serial+'/'+String(stock).padStart(serialWidth,'0');
          label.querySelector('[data-label-category]').textContent=item.category||'';
          const canvas=label.querySelector('.barcode-canvas');
          canvas.setAttribute('aria-label','Barcode Code 39 '+unitBarcode);
          const result=drawCode39(canvas,unitBarcode);
          if(!result.ok){
            message=result.message;
            break;
          }
          fragment.appendChild(label);
        }
        if(!message)collection.appendChild(fragment);
      }
    }

    const ready=!message&&collection.childElementCount===stock;
    document.getElementById('labelDialogTitle').textContent=item.name||'Label inventaris';
    countLabel.textContent=stock>0?stock+' label unik untuk '+(item.name||'barang ini'):'Tidak ada label tersedia';
    if(message){
      batchError.textContent=message;
      batchError.hidden=false;
    }
    printButton.disabled=!ready;
    document.getElementById('labelDialog').showModal();
  });
});

document.getElementById('printLabel')?.addEventListener('click',()=>{
  if(!document.getElementById('printLabel').disabled)window.print();
});

document.querySelectorAll('[data-edit]').forEach(button=>{
  button.addEventListener('click',()=>{
    const item=JSON.parse(button.dataset.edit);
    document.getElementById('itemId').value=item.id_barang;
    document.getElementById('itemName').value=item.nama_barang||'';
    document.getElementById('itemCode').value=item.kode_barang||'';
    document.getElementById('itemBarcode').value=item.barcode||'';
    document.getElementById('itemCategory').value=item.id_kategori||'';
    document.getElementById('itemStock').value=item.stok||0;
    document.getElementById('itemCondition').value=item.kondisi||'baik';
    document.getElementById('itemNote').value=item.keterangan||'';
    setItemImagePreview(item.gambar||'');
    document.getElementById('itemDialogTitle').textContent='Edit barang';
    document.getElementById('itemDialog').showModal();
  });
});
let itemImageObjectUrl=null;
function setItemImagePreview(source){
  const preview=document.getElementById('itemImagePreview');
  const placeholder=document.getElementById('itemImagePlaceholder');
  if(!preview||!placeholder)return;
  if(itemImageObjectUrl){URL.revokeObjectURL(itemImageObjectUrl);itemImageObjectUrl=null;}
  if(source){preview.src=source;preview.hidden=false;placeholder.hidden=true;}
  else{preview.removeAttribute('src');preview.hidden=true;placeholder.hidden=false;}
}
document.querySelector('[data-new-item]')?.addEventListener('click',()=>{
  document.getElementById('itemForm')?.reset();
  document.getElementById('itemId').value='';
  document.getElementById('itemDialogTitle').textContent='Tambah barang';
  setItemImagePreview('');
});
document.getElementById('itemImage')?.addEventListener('change',event=>{
  const file=event.currentTarget.files?.[0];
  if(!file){setItemImagePreview('');return;}
  if(itemImageObjectUrl)URL.revokeObjectURL(itemImageObjectUrl);
  itemImageObjectUrl=URL.createObjectURL(file);
  const preview=document.getElementById('itemImagePreview');
  const placeholder=document.getElementById('itemImagePlaceholder');
  preview.src=itemImageObjectUrl;preview.hidden=false;placeholder.hidden=true;
});
document.getElementById('itemDialog')?.addEventListener('close',()=>{
  if(itemImageObjectUrl){URL.revokeObjectURL(itemImageObjectUrl);itemImageObjectUrl=null;}
  const imageInput=document.getElementById('itemImage');
  if(imageInput)imageInput.value='';
});
document.querySelectorAll('[data-category]').forEach(button=>{
  button.addEventListener('click',()=>{
    const item=JSON.parse(button.dataset.category);
    document.getElementById('categoryId').value=item.id_kategori;
    document.getElementById('categoryName').value=item.nama_kategori||'';
    document.getElementById('categoryDesc').value=item.deskripsi||'';
    document.getElementById('categoryDialogTitle').textContent='Edit kategori';
    document.getElementById('categoryDialog').showModal();
  });
});
document.querySelectorAll('[data-user]').forEach(button=>{
  button.addEventListener('click',()=>{
    const item=JSON.parse(button.dataset.user);
    document.getElementById('userId').value=item.id_user;
    document.getElementById('userName').value=item.nama_lengkap||'';
    document.getElementById('userUsername').value=item.username||'';
    document.getElementById('userRole').value=item.role||'peminjam';
    document.getElementById('userStatus').value=item.status||'aktif';
    document.getElementById('userPhone').value=item.no_telp||'';
    document.getElementById('userPassword').value='';
    document.getElementById('userDialogTitle').textContent='Edit pengguna';
    document.getElementById('userDialog').showModal();
  });
});
document.querySelectorAll('[data-return]').forEach(button=>{
  button.addEventListener('click',()=>{
    const loan=JSON.parse(button.dataset.return);
    document.getElementById('returnLoanId').value=loan.id_peminjaman;
    document.getElementById('returnTitle').textContent=loan.nama_barang+' · '+loan.nama_lengkap;
    document.getElementById('returnDialog').showModal();
  });
});
document.querySelectorAll('[data-reject]').forEach(button=>{
  button.addEventListener('click',()=>{
    const note=prompt('Alasan penolakan:');
    if(note===null)return;
    const form=document.createElement('form');form.method='post';
    for(const [name,value] of Object.entries({_csrf:document.querySelector('input[name="_csrf"]')?.value||'',action:'reject',id_peminjaman:button.dataset.reject,catatan:note})){const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;form.appendChild(input)}
    document.body.appendChild(form);form.submit();
  });
});
document.querySelectorAll('[data-report]').forEach(button=>{
  button.addEventListener('click',()=>{
    document.querySelectorAll('[data-report]').forEach(b=>b.classList.remove('active'));
    button.classList.add('active');
    document.getElementById('inventoryReport').hidden=button.dataset.report!='inventory';
    document.getElementById('loansReport').hidden=button.dataset.report!='loans';
  });
});

document.querySelectorAll('[data-confirm-restore]').forEach(form=>{
  form.addEventListener('submit',event=>{
    if(!window.confirm('Restore database dapat mengganti atau menghapus data saat ini. Lanjutkan hanya jika file backup sudah benar.'))event.preventDefault();
  });
});

const loanForm=document.querySelector('#loanDialog form');
if(loanForm){
  const loanItemSelect=document.getElementById('loanItemSelect');
  const loanQuantity=loanForm.querySelector('[data-loan-quantity]');
  const loanLimitHint=document.getElementById('loanLimitHint');
  const loanSubmit=document.getElementById('submitLoan');
  const remainingUnits=Number(loanLimitHint?.dataset.remaining)||0;
  function updateLoanQuantityLimit(){
    const selected=loanItemSelect?.selectedOptions[0];
    const stock=Number(selected?.dataset.stock)||0;
    const allowed=Math.max(0,Math.min(3,remainingUnits,stock));
    loanQuantity.max=String(Math.max(1,allowed));
    loanQuantity.disabled=allowed<1;
    loanSubmit.disabled=allowed<1;
    loanQuantity.setCustomValidity('');
    if(allowed<1){
      loanLimitHint.setAttribute('data-type','error');
      loanLimitHint.textContent=remainingUnits<1
        ? 'Batas 3 unit peminjaman aktif Anda sudah tercapai. Selesaikan pengembalian terlebih dahulu.'
        : 'Barang ini sedang tidak memiliki stok yang dapat dipinjam.';
      return allowed;
    }
    if(Number(loanQuantity.value)>allowed){
      loanLimitHint.setAttribute('data-type','error');
      loanQuantity.setCustomValidity('Maksimal '+allowed+' unit untuk pengajuan ini.');
      loanLimitHint.textContent='Jumlah melebihi batas. Maksimal '+allowed+' unit untuk barang ini.';
    }else{
      loanLimitHint.removeAttribute('data-type');
      loanLimitHint.textContent='Maksimal 3 unit per pengajuan. Stok barang: '+stock+' unit. Sisa jatah aktif Anda: '+remainingUnits+' unit.';
    }
    return allowed;
  }
  loanItemSelect?.addEventListener('change',()=>{
    loanQuantity.value='1';
    updateLoanQuantityLimit();
  });
  loanQuantity?.addEventListener('input',updateLoanQuantityLimit);
  loanForm.addEventListener('submit',event=>{
    const allowed=updateLoanQuantityLimit();
    if(allowed<1||Number(loanQuantity.value)<1||Number(loanQuantity.value)>allowed){
      event.preventDefault();
      loanLimitHint.setAttribute('data-type','error');
      loanQuantity.reportValidity();
    }
  });
  updateLoanQuantityLimit();
}

const scanDialog=document.getElementById('scanDialog');
if(scanDialog){
  const scannerInput=document.getElementById('scannerInput');
  const scannerForm=document.getElementById('scannerSearchForm');
  const scanStatus=document.getElementById('scanStatus');
  const startCameraButton=document.getElementById('startCamera');
  const stopCameraButton=document.getElementById('stopCamera');
  const cameraVideo=document.getElementById('barcodeVideo');
  const cameraPlaceholder=document.getElementById('cameraPlaceholder');
  let cameraStream=null;
  let detector=null;
  let scanFrame=null;
  function setScanStatus(message,type=''){
    if(!scanStatus)return;
    scanStatus.textContent=message;
    scanStatus.dataset.type=type;
  }

  function stopCamera(){
    if(scanFrame!==null){
      cancelAnimationFrame(scanFrame);
      scanFrame=null;
    }
    if(cameraStream){
      cameraStream.getTracks().forEach(track=>track.stop());
      cameraStream=null;
    }
    if(cameraVideo){
      cameraVideo.srcObject=null;
      cameraVideo.hidden=true;
    }
    if(cameraPlaceholder)cameraPlaceholder.hidden=false;
    if(stopCameraButton)stopCameraButton.hidden=true;
  }

  function submitScan(value){
    const scanned=String(value||'').trim();
    if(!scanned){
      setScanStatus('Kode barcode kosong. Masukkan kode atau pindai ulang.','error');
      scannerInput?.focus();
      return;
    }
    stopCamera();
    if(scannerInput)scannerInput.value=scanned;
    setScanStatus('Barcode terbaca: '+scanned+'. Membuka hasil pencarian…','success');
    scannerForm.submit();
  }

  async function scanCameraFrame(){
    if(!cameraStream||!detector||!cameraVideo)return;
    try{
      if(cameraVideo.readyState>=HTMLMediaElement.HAVE_CURRENT_DATA){
        const codes=await detector.detect(cameraVideo);
        if(codes.length){
          const rawValue=String(codes[0].rawValue||'').trim();
          if(rawValue){
            submitScan(rawValue);
            return;
          }
        }
      }
    }catch(error){
      setScanStatus('Pemindaian kamera terganggu. Coba lagi atau gunakan input manual.','error');
    }
    scanFrame=requestAnimationFrame(scanCameraFrame);
  }

  async function startCamera(){
    stopCamera();
    if(!window.isSecureContext){
      setScanStatus('Kamera memerlukan HTTPS atau localhost. Gunakan pemindai USB atau input manual.','error');
      return;
    }
    if(!navigator.mediaDevices||typeof navigator.mediaDevices.getUserMedia!=='function'){
      setScanStatus('Kamera tidak tersedia di browser ini. Gunakan pemindai USB atau input manual.','error');
      return;
    }
    if(!('BarcodeDetector' in window)){
      setScanStatus('Browser tidak mendukung BarcodeDetector. Gunakan Chrome/Edge dengan fitur pemindaian aktif, pemindai USB, atau input manual.','error');
      return;
    }
    try{
      const supported=typeof BarcodeDetector.getSupportedFormats==='function'
        ? await BarcodeDetector.getSupportedFormats()
        : [];
      const formats=supported.length
        ? supported.filter(format=>['code_39','ean_13','ean_8','upc_a','upc_e','qr_code','code_128','code_93','codabar','itf'].includes(format))
        : ['code_39','ean_13','ean_8','upc_a','upc_e','qr_code','code_128','codabar','itf'];
      detector=formats.length?new BarcodeDetector({formats}):new BarcodeDetector();
    }catch(error){
      try{detector=new BarcodeDetector();}
      catch(fallbackError){
        setScanStatus('BarcodeDetector tidak dapat diinisialisasi. Gunakan pemindai USB atau input manual.','error');
        return;
      }
    }

    setScanStatus('Meminta izin kamera…','info');
    try{
      cameraStream=await navigator.mediaDevices.getUserMedia({
        audio:false,
        video:{facingMode:{ideal:'environment'},width:{ideal:1280},height:{ideal:720}}
      });
      cameraVideo.srcObject=cameraStream;
      await cameraVideo.play();
      cameraVideo.hidden=false;
      cameraPlaceholder.hidden=true;
      stopCameraButton.hidden=false;
      setScanStatus('Kamera aktif. Arahkan barcode ke tengah pratinjau.','success');
      scanFrame=requestAnimationFrame(scanCameraFrame);
    }catch(error){
      const name=error&&error.name?error.name:'';
      if(name==='NotAllowedError'||name==='PermissionDeniedError'){
        setScanStatus('Izin kamera ditolak. Aktifkan izin kamera pada browser lalu pilih Mulai kamera lagi.','error');
      }else if(name==='NotFoundError'||name==='OverconstrainedError'){
        setScanStatus('Kamera tidak ditemukan atau tidak dapat digunakan. Sambungkan kamera atau gunakan input manual.','error');
      }else if(name==='NotReadableError'||name==='AbortError'){
        setScanStatus('Kamera sedang digunakan atau tidak dapat dibuka. Tutup aplikasi lain lalu coba lagi.','error');
      }else{
        setScanStatus('Kamera tidak dapat dibuka: '+(error&&error.message?error.message:'kesalahan tidak diketahui')+'. Gunakan input manual.','error');
      }
      stopCamera();
    }
  }

  startCameraButton?.addEventListener('click',startCamera);
  stopCameraButton?.addEventListener('click',()=>{
    stopCamera();
    setScanStatus('Kamera dihentikan. Input manual tetap tersedia.','info');
  });
  document.querySelector('[data-close-scan]')?.addEventListener('click',()=>scanDialog.close());
  scanDialog.addEventListener('close',()=>{
    stopCamera();
  });
  document.querySelector('[data-dialog="scanDialog"]')?.addEventListener('click',()=>{
    setTimeout(()=>{
      if(scannerInput)scannerInput.focus();
    },0);
  });
  scannerForm?.addEventListener('submit',(event)=>{
    event.preventDefault();
    submitScan(scannerInput?.value||'');
  });
  scannerInput?.addEventListener('keydown',(event)=>{
    if(event.key==='Enter'){
      event.preventDefault();
      submitScan(scannerInput.value);
    }
  });
}

const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
document.querySelectorAll('[data-count]').forEach(element=>{
  const target=Number(element.dataset.count);
  if(!Number.isFinite(target)||target<0)return;
  if(reducedMotion){element.textContent=new Intl.NumberFormat('id-ID').format(target);return;}
  const duration=620;
  const start=performance.now();
  function countFrame(now){
    const progress=Math.min(1,(now-start)/duration);
    const eased=1-Math.pow(1-progress,3);
    element.textContent=new Intl.NumberFormat('id-ID').format(Math.round(target*eased));
    if(progress<1)requestAnimationFrame(countFrame);
  }
  requestAnimationFrame(countFrame);
});

const donut=document.querySelector('.status-donut');
if(donut){
  const segments=[...donut.querySelectorAll('.donut-segment')];
  const total=segments.reduce((sum,segment)=>sum+Math.max(0,Number(segment.dataset.value)||0),0);
  const radius=Number(segments[0]?.getAttribute('r'))||46;
  const circumference=2*Math.PI*radius;
  let offset=0;
  segments.forEach(segment=>{
    const value=Math.max(0,Number(segment.dataset.value)||0);
    const length=total>0?circumference*value/total:0;
    segment.style.strokeDasharray=`${length} ${circumference-length}`;
    segment.style.strokeDashoffset=String(-offset);
    offset+=length;
  });
  if(reducedMotion){
    segments.forEach(segment=>segment.style.transition='none');
  }else{
    segments.forEach(segment=>{
      segment.style.strokeDasharray=`0 ${circumference}`;
      segment.style.strokeDashoffset='0';
    });
    requestAnimationFrame(()=>requestAnimationFrame(()=>segments.forEach(segment=>{
      const value=Math.max(0,Number(segment.dataset.value)||0);
      const length=total>0?circumference*value/total:0;
      segment.style.strokeDasharray=`${length} ${circumference-length}`;
      segment.style.strokeDashoffset=String(-segments.slice(0,segments.indexOf(segment)).reduce((sum,previous)=>{
        return sum+(total>0?circumference*(Number(previous.dataset.value)||0)/total:0);
      },0));
    })));
  }
}
