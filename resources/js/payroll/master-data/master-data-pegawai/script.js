const initPayrollMasterDataPegawaiRoots = new WeakSet();

function initPayrollMasterDataPegawai() {
    const root = document.getElementById('payroll-master-data-pegawai');

    if (!root || initPayrollMasterDataPegawaiRoots.has(root)) {
        return;
    }

    initPayrollMasterDataPegawaiRoots.add(root);
    var $=function(i){return document.getElementById(i)};
      var STAT={aktif:0,nonaktif:0};
      // Data awal ikut dirender server supaya tabel langsung terisi tanpa
      // menunggu permintaan API setelah halaman tampil.
      var D=[];
      var st={f:"aktif",k:"nama",d:1,open:{}};
      var API="/api/master-data-pegawai";
      var awal=null;
      try{awal=JSON.parse(($("payroll-pegawai-awal")||{}).textContent||"null")}catch(_){awal=null}
      if(awal){D=awal.data||[];STAT=awal.counts||STAT}
      var COLS=[["nama","Pegawai"],["nik","NIK"],["rek","No. Rekening"],["aktif","Status"],["gaji","Gaji Pokok"]];
      function rp(n){return "Rp "+Number(n).toLocaleString("id-ID")}
      function esc(v){return String(v==null?"":v).replace(/&/g,"&amp;").replace(/"/g,"&quot;").replace(/</g,"&lt;")}
      function pesanError(err){var d=err&&err.response&&err.response.data,errors=d&&d.errors,k=errors&&Object.keys(errors)[0];return k?errors[k][0]:(d&&d.message)||"Permintaan gagal diproses. Coba lagi."}
      function ini(n){return n.split(/\s+/).slice(0,2).map(function(w){return w[0]}).join("")}
      $("sr").innerHTML=COLS.map(function(c){return '<option value="'+c[0]+':1">'+c[1]+' ↑</option><option value="'+c[0]+':-1">'+c[1]+' ↓</option>'}).join("");

      function cell(l,v,money){var z=v===undefined||v===null||v==="";var zero=money&&!z&&+v===0;
        return '<div class="c"><span>'+l+'</span><b'+(z||zero?' class="z"':'')+'>'+(z?"–":esc(money?rp(v):v))+'</b></div>'}
      function opsiBpjs(v){return v?[].filter.call($("f-bpjs").options,function(o){return o.value===String(v)})[0]:null}
      function namaBpjs(v){var o=opsiBpjs(v);return o?o.textContent:v}
      function statusDep(v,a){return v?v+(a?" (Aktif)":" (Tidak aktif)"):(a?"Aktif":"Tidak aktif")}
      function detail(r){
        return '<div class="gd">'+cell("Gol. BPJS",namaBpjs(r.bpjs))+
          cell("Gaji Pokok",r.gaji,1)+cell("Profesional/Keahlian",r.prof,1)+cell("Position/Jabatan",r.pos,1)+cell("External PR Allowance",r.ext,1)+
          cell("Add Job",r.add,1)+cell("Transport/Day",r.trans,1)+cell("Lunch/Day",r.lunch,1)+cell("Performance",r.perf,1)+
          cell("Simpanan Koperasi",r.kop,1)+cell("NPWP",String(r.npwp||"").replace(/\D/g,""))+cell("Code Grup Pajak",r.gpajak)+
          cell("Code Grup Status Pernikahan",r.gnikah)+cell("Code Status Pajak",r.spajak)+
          cell("Dependent 1",r.dep1||r.dep1_aktif?statusDep(r.dep1,r.dep1_aktif):"")+
          cell("Dependent 2",r.dep2||r.dep2_aktif?statusDep(r.dep2,r.dep2_aktif):"")+
          cell("Dependent 3",r.dep3||r.dep3_aktif?statusDep(r.dep3,r.dep3_aktif):"")+'</div>';
      }
      function list(){
        var q=$("q").value.trim().toLowerCase();
        return D.filter(function(r){
          if(st.f==="aktif"&&!r.aktif)return false;if(st.f==="off"&&r.aktif)return false;
          return !q||[r.nama,r.nik,r.email,r.rek,r.tlp||""].join(" ").toLowerCase().indexOf(q)>-1;
        }).sort(function(a,b){var x=a[st.k],y=b[st.k];
          if(x==null&&y==null)return 0;if(x==null)return st.d;if(y==null)return -st.d;
          if(typeof x==="string")return x.localeCompare(y,"id",{numeric:true})*st.d;return (x>y?1:x<y?-1:0)*st.d});
      }
      function load(){
        return window.axios.get("/api/master-data-pegawai").then(function(res){
          D=(res.data&&res.data.data)||[];
          STAT=(res.data&&res.data.counts)||{aktif:0,nonaktif:0};
          $("sa").textContent=STAT.aktif;$("sn").textContent=STAT.nonaktif;
          render();
        }).catch(function(){
          D=[];render();
          if(window.Alert)window.Alert.error("Data pegawai gagal dimuat. Coba muat ulang halaman.","Gagal memuat");
        });
      }
      function render(){
        var L=list();
        $("tb").innerHTML=L.length?L.map(function(r){
          var o=!!st.open[r.id];
          return '<tr class="m" data-t="'+r.id+'" tabindex="0" role="button" aria-expanded="'+o+'"><td class="pc"><div class="pw"><span class="tg"><svg class="i" viewBox="0 0 16 16" style="width:12px;height:12px"><path d="M6 3.5l5 4.5-5 4.5"/></svg></span>'+
            '<div class="av">'+esc(ini(r.nama))+'</div><div><div class="nm">'+esc(r.nama)+'</div><div class="em">'+esc(r.email)+'</div></div></div></td>'+
            '<td data-l="NIK">'+esc(r.nik)+'</td><td data-l="No. Rekening">'+esc(r.rek)+'</td>'+
            '<td data-l="Status"><span class="bg'+(r.aktif?'':' off')+'">'+(r.aktif?'Aktif':'Tidak aktif')+'</span></td>'+
            '<td class="r gj" data-l="Gaji Pokok">'+(r.gaji==null?"–":rp(r.gaji))+'</td>'+
            '<td class="ac"><button type="button" class="btn sm" data-e="'+r.id+'">Edit</button></td></tr>'+
            (o?'<tr class="d"><td colspan="6">'+detail(r)+'</td></tr>':'');
        }).join(""):'<tr class="d"><td colspan="6" class="empty">Tidak ada data pegawai.</td></tr>';
        document.querySelectorAll("th.s").forEach(function(h){var on=h.dataset.k===st.k;h.classList.toggle("on",on);h.querySelector(".so").textContent=on&&st.d<0?"▼":"▲"});
        $("sr").value=st.k+":"+st.d;
        document.querySelectorAll("#sg button").forEach(function(b){b.classList.toggle("on",b.dataset.f===st.f)});
      }
      $("tb").addEventListener("click",function(e){
        var ed=e.target.closest("[data-e]"),t=e.target.closest("tr.m");
        if(ed){var r=D.filter(function(x){return x.id===+ed.dataset.e})[0];if(r)bukaEdit(r)}
        else if(t)toggle(t.dataset.t);
      });
      $("tb").addEventListener("keydown",function(e){
        var t=e.target.closest("tr.m");if(!t||e.target!==t||(e.key!=="Enter"&&e.key!==" "))return;
        e.preventDefault();toggle(t.dataset.t);
      });
      function toggle(id){if(st.open[id])delete st.open[id];else st.open[id]=true;render();var n=document.querySelector('tr.m[data-t="'+id+'"]');if(n)n.focus({preventScroll:true})}
      document.querySelector("thead").addEventListener("click",function(e){
        var h=e.target.closest("th.s");if(!h)return;
        if(st.k===h.dataset.k)st.d=-st.d;else{st.k=h.dataset.k;st.d=1}render();
      });
      $("sr").onchange=function(){var p=this.value.split(":");st.k=p[0];st.d=+p[1];render()};
      $("sg").addEventListener("click",function(e){var b=e.target.closest("[data-f]");if(b){st.f=b.dataset.f;render()}});
      $("q").oninput=render;

      // ---- edit payroll ----
      var dlg=$("dlg"),editId=null;
      var sel=$("f-bpjs"),fbbtn=$("fb-btn"),fbmenu=$("fb-menu"),fblbl=$("fb-lbl");
      function itemBpjs(v,t){var b=document.createElement("button");b.type="button";b.setAttribute("role","option");b.dataset.v=v;b.textContent=t;return b}
      Array.prototype.forEach.call(sel.options,function(o){fbmenu.appendChild(itemBpjs(o.value,o.textContent))});
      function tutupBpjs(){fbmenu.hidden=true;fbbtn.setAttribute("aria-expanded","false")}
      function pilihBpjs(v){var o=opsiBpjs(v),t=String(v||"");
        fblbl.textContent=o?o.textContent:"--Pilih--";
        Array.prototype.forEach.call(fbmenu.children,function(b){b.setAttribute("aria-selected",b.dataset.v===t?"true":"false")})}
      fbbtn.onclick=function(){
        if(fbmenu.hidden){
          fbmenu.hidden=false;fbbtn.setAttribute("aria-expanded","true");
          var cur=fbmenu.querySelector('[aria-selected="true"]');if(cur)cur.focus();
        }else{tutupBpjs()}
      };
      fbmenu.addEventListener("click",function(e){var b=e.target.closest("[data-v]");if(!b)return;
        sel.value=b.dataset.v;pilihBpjs(sel.value);tutupBpjs();fbbtn.focus()});
      document.addEventListener("click",function(e){if(!fbmenu.hidden&&!e.target.closest(".sel"))tutupBpjs()});
      document.addEventListener("keydown",function(e){if(e.key==="Escape"&&!fbmenu.hidden){e.stopImmediatePropagation();tutupBpjs();fbbtn.focus()}});

      var FIELDS=[["f-gaji","gaji_pokok","gaji"],["f-prof","tunjangan_profesional","prof"],["f-pos","tunjangan_jabatan","pos"],["f-ext","tunjangan_external","ext"],["f-add","add_job","add"],["f-trans","transport_per_hari","trans"],["f-lunch","makan_per_hari","lunch"],["f-perf","performance","perf"]];
      var DEPS=[1,2,3];
      function formatAngka(el){
        var kiri=el.value.slice(0,el.selectionStart||0).replace(/\D/g,"").length,digit=el.value.replace(/\D/g,"");
        el.value=digit?Number(digit).toLocaleString("id-ID"):"";
        var i=0,n=0;
        if(kiri>0){for(;i<el.value.length;i++){if(/\d/.test(el.value.charAt(i))&&++n===kiri){i++;break}}}
        try{el.setSelectionRange(i,i)}catch(_){}
      }
      $("df").addEventListener("input",function(e){if(e.target.hasAttribute("data-num"))formatAngka(e.target)});
      function nilai(id){var v=$(id).value.replace(/\D/g,"");if(v==="")return null;var n=Number(v);return isFinite(n)&&n>=0?n:NaN}
      function tutupEdit(){dlg.hidden=true;document.body.style.overflow=""}
      function bukaEdit(r){
        editId=r.id;
        $("dav").textContent=ini(r.nama);
        $("dsub").textContent=r.nama;
        $("dst").textContent=r.aktif?"Aktif":"Tidak aktif";
        $("dst").classList.toggle("off",!r.aktif);
        $("dt").textContent="Edit Payroll";
        var lama=sel.querySelector("[data-lama]");if(lama)lama.remove();
        var lamaBtn=fbmenu.querySelector("[data-lama]");if(lamaBtn)lamaBtn.remove();
        var bpjs=r.bpjs||"";
        if(bpjs&&!opsiBpjs(bpjs)){
          var o=new Option(bpjs+" (tidak terdaftar)",bpjs);o.dataset.lama="1";sel.appendChild(o);
          var mb=itemBpjs(bpjs,o.textContent);mb.dataset.lama="1";fbmenu.appendChild(mb);
        }
        sel.value=bpjs;
        pilihBpjs(bpjs);
        tutupBpjs();
        FIELDS.forEach(function(f){var v=r[f[2]];$(f[0]).value=v==null?"":Number(v).toLocaleString("id-ID")});
        DEPS.forEach(function(n){$("f-dep"+n).value=r["dep"+n]||"";$("f-dep"+n+"-aktif").checked=!!r["dep"+n+"_aktif"]});
        dlg.hidden=false;
        document.body.style.overflow="hidden";
        fbbtn.focus();
      }
      $("dx").onclick=tutupEdit;$("dx2").onclick=tutupEdit;
      dlg.addEventListener("click",function(e){if(e.target===dlg)tutupEdit()});
      document.addEventListener("keydown",function(e){
        if(e.key==="Escape"&&!dlg.hidden&&!document.querySelector(".alert-ov"))tutupEdit();
      });
      $("df").onsubmit=function(e){
        e.preventDefault();
        var r=D.filter(function(x){return x.id===editId})[0];if(!r)return;
        if(FIELDS.some(function(f){return isNaN(nilai(f[0]))})){
          window.Alert.error("Isi rupiah dengan angka 0 atau lebih.","Nilai belum valid");return;
        }
        var data={golongan_bpjs:$("f-bpjs").value||null};
        FIELDS.forEach(function(f){data[f[1]]=nilai(f[0])});
        DEPS.forEach(function(n){
          data["dependent_"+n]=$("f-dep"+n).value.trim()||null;
          data["dependent_"+n+"_aktif"]=$("f-dep"+n+"-aktif").checked;
        });
        window.Alert.confirm({title:"Simpan Perubahan",message:"Simpan data payroll "+r.nama+"?",yes:"Simpan",no:"Batal"}).then(function(ok){
          if(!ok)return;
          window.axios.put(API+"/"+editId,data).then(function(){
            tutupEdit();load();window.Alert.success("Data payroll "+r.nama+" tersimpan.","Tersimpan");
          }).catch(function(err){window.Alert.error(pesanError(err),"Gagal menyimpan")});
        });
      };

      // ---- export & import ----
      $("ex").onclick=function(){
        window.Alert.confirm({title:"Export Data",message:"Unduh data payroll pegawai sebagai file .xlsx?",yes:"Unduh",no:"Batal"}).then(function(ok){
          if(!ok)return;
          var a=document.createElement("a");a.href=API+"/export";document.body.appendChild(a);a.click();a.remove();
          window.Alert.success("File export sedang diunduh.","Export");
        });
      };
      $("im").onclick=function(){$("fi").click()};
      $("fi").onchange=function(){
        var input=this,file=input.files&&input.files[0];if(!file)return;
        input.value="";
        window.ImportPreview.buka({
          file:file,
          url:API+"/import",
          judul:"Verifikasi import data payroll",
          onSelesai:function(res){
            load();
            window.Alert.success(((res&&res.diperbarui)||0)+" data payroll diperbarui.","Import selesai");
          }
        });
      };

      if(awal){
        $("sa").textContent=STAT.aktif;$("sn").textContent=STAT.nonaktif;
        render();
      }else{
        load();
      }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollMasterDataPegawai);
} else {
    initPayrollMasterDataPegawai();
}

document.addEventListener('livewire:navigated', initPayrollMasterDataPegawai);
