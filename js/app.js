function peticion(url, datos, callback) {
    const opciones = datos ? {method:'POST', body:datos} : {};
    fetch(url, opciones).then(function(res){return res.json();})
    .then(function(data){callback(data);})
    .catch(function(){APP.aviso('Error de comunicación con el servidor. Recargue antes de repetir la operación.',true);});
}
function enviar(archivo, accion, campos, terminado) {
    if(APP.ocupado || !APP.cargado) return;
    APP.ocupado=true;
    const datos=new FormData();
    Object.keys(campos).forEach(function(k){datos.append(k,campos[k]);});
    fetch('php/'+archivo+'.php?accion='+accion,{method:'POST',body:datos})
    .then(function(res){return res.json();})
    .then(function(r){
        if(r.error){APP.aviso(r.error,true);return;}
        if(terminado) terminado();
        APP.aviso(r.mensaje || 'Operación guardada.');
        return APP.cargarBD();
    }).catch(function(){APP.aviso('No se pudo verificar la operación. Recargue antes de repetirla.',true);})
    .finally(function(){APP.ocupado=false;});
}
const APP={datos:{},modulos:[],ocupado:false,cargado:false,
    iniciar:function(){
        Object.keys(DATOS_INICIALES).forEach(k=>this.datos[k]=[]);
        document.querySelectorAll('[data-vista]').forEach(b=>b.addEventListener('click',()=>this.ir(b.dataset.vista)));
        const reiniciar=document.getElementById('reiniciarDatos');if(reiniciar) reiniciar.remove();
        this.modulos.forEach(m=>m.iniciar());this.actualizar();this.cargarBD();
    },
    cargarBD:function(){
        this.cargado=false;
        return fetch('php/catalogos.php?accion=listar').then(r=>r.json()).then(cat=>{
            if(cat.error) throw new Error(cat.error);
            return fetch('php/operaciones.php?accion=listar').then(r=>r.json()).then(op=>{
                if(op.error) throw new Error(op.error);
                Object.assign(this.datos,cat,op);this.cargado=true;this.actualizar();
            });
        }).catch(e=>this.aviso('No se pudieron cargar los datos: '+e.message,true));
    },
    actualizar:function(){this.modulos.forEach(modulo=>modulo.mostrar());this.panelInicio();},
    ir:function(vista){
        document.querySelectorAll('.vista').forEach(item=>item.classList.toggle('activa',item.id==='vista-'+vista));
        document.querySelectorAll('[data-vista]').forEach(b=>b.classList.toggle('activo',b.dataset.vista===vista));
        this.actualizar();
    },
    aviso:function(texto,error=false){const elemento=document.getElementById('mensajeGlobal');elemento.textContent=texto;elemento.className='mensaje'+(error?' error':'');window.scrollTo(0,0);},
    limpiarAviso:function(){document.getElementById('mensajeGlobal').className='mensaje oculto';},
    siguiente:function(tabla,id){return Math.max(0,...this.datos[tabla].map(item=>Number(item[id])||0))+1;},
    buscar:function(tabla,id,valor){return this.datos[tabla].find(item=>Number(item[id])===Number(valor));},
    nombre:function(tabla,id,valor){const item=this.buscar(tabla,id,valor);return item?(item.nombre||item.nombre_rol):'No encontrado';},
    seguro:function(valor){return String(valor??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');},
    numero:function(valor){return Number(valor||0).toLocaleString('es-CR',{maximumFractionDigits:2});},
    colones:function(valor){return '₡'+Number(valor||0).toLocaleString('es-CR',{minimumFractionDigits:2,maximumFractionDigits:2});},
    opciones:function(elemento,tabla,id,texto,seleccion){
        const actual=seleccion===undefined?elemento.value:String(seleccion);
        elemento.innerHTML=this.datos[tabla].map(item=>`<option value="${item[id]}">${this.seguro(item[texto])}</option>`).join('');
        if([...elemento.options].some(op=>op.value===actual))elemento.value=actual;
    },
    disponible:function(idInsumo){
        const hoy=new Date().toISOString().slice(0,10);
        return this.datos.lote.filter(l=>Number(l.id_insumo)===Number(idInsumo)&&Number(l.cantidad_actual)>0&&l.fecha_vencimiento>=hoy).reduce((s,l)=>s+Number(l.cantidad_actual),0);
    },
    panelInicio:function(){
        const d = this.datos;
        const alertas = d.insumo.filter(i => this.disponible(i.id_insumo) < Number(i.stock_minimo)).length;

        document.getElementById('panelInicio').innerHTML = `
            <div class="indicador-grid">

                <div class="indicador">
                    Eventos registrados
                    <strong>${d.evento.length}</strong>
                </div>

                <div class="indicador">
                    Menús disponibles
                    <strong>${d.menu.length}</strong>
                </div>

                <div class="indicador">
                    Insumos bajo mínimo
                    <strong>${alertas}</strong>
                </div>

                <div class="indicador">
                    Registros de sobrantes
                    <strong>${d.sobrante.length}</strong>
                </div>

            </div>

            <div class="tarjeta">
                <h3>Flujo de trabajo</h3>

                <div class="flujo-trabajo">

                    <div class="flujo-paso">
                        <span>1</span>
                        <h4>Registrar evento</h4>
                        <p>Ingresar los datos del cliente y los invitados.</p>
                    </div>

                    <div class="flujo-paso">
                        <span>2</span>
                        <h4>Elegir menú</h4>
                        <p>Seleccionar las recetas para el evento.</p>
                    </div>

                    <div class="flujo-paso">
                        <span>3</span>
                        <h4>Calcular insumos</h4>
                        <p>Determinar cantidades y compras necesarias.</p>
                    </div>

                    <div class="flujo-paso">
                        <span>4</span>
                        <h4>Confirmar evento</h4>
                        <p>Actualizar las existencias mediante FEFO.</p>
                    </div>

                    <div class="flujo-paso">
                        <span>5</span>
                        <h4>Registrar sobrantes</h4>
                        <p>Controlar las cantidades y su destino.</p>
                    </div>

                    <div class="flujo-paso">
                        <span>6</span>
                        <h4>Consultar reportes</h4>
                        <p>Revisar los costos y desperdicios registrados.</p>
                    </div>

                </div>

                <p class="ayuda">
                    Los datos se consultan y almacenan en MySQL mediante PHP.
                </p>
            </div>
        `;
    }
};
document.addEventListener('DOMContentLoaded',()=>APP.iniciar());
