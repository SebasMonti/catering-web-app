// Integrante 2: menus, recetas y relacion receta_ingrediente / menu_receta.
APP.modulos.push({
    agregarFilaIngrediente:function(){
        const cont=document.getElementById('contenedorIngredientesReceta');
        const fila=document.createElement('div');
        fila.className='fila-ing-receta';
        fila.style.cssText='display:grid;grid-template-columns:2fr 1fr auto;gap:6px;margin-top:6px;';
        fila.innerHTML='<select class="ing-sel" required></select><input class="ing-cant" type="number" min="0.01" step="0.01" placeholder="Cantidad neta" required><button type="button" class="boton-secundario boton-pequeno btn-del-ing">×</button>';
        APP.opciones(fila.querySelector('.ing-sel'),'insumo','id_insumo','nombre');
        fila.querySelector('.btn-del-ing').addEventListener('click',()=>{if(cont.querySelectorAll('.fila-ing-receta').length>1)fila.remove();});
        cont.appendChild(fila);
    },
    iniciar:function(){
        this.agregarFilaIngrediente();
        document.getElementById('btnAgregarIngrediente').addEventListener('click',()=>this.agregarFilaIngrediente());
        document.getElementById('formReceta').addEventListener('submit',evento=>{
            evento.preventDefault();const nombre=document.getElementById('nombreReceta').value.trim();
            const tamano=Number(document.getElementById('tamanoPorcion').value);
            const rendimiento=Number(document.getElementById('rendimiento').value);
            const filas=[...document.querySelectorAll('#contenedorIngredientesReceta .fila-ing-receta')];
            const ingredientes=filas.map(f=>({id_insumo:Number(f.querySelector('.ing-sel').value),cantidad_neta:Number(f.querySelector('.ing-cant').value)})).filter(x=>x.cantidad_neta>0);
            if(!nombre||tamano<=0||rendimiento<=0||rendimiento>100||!ingredientes.length){APP.aviso('Completá los datos válidos de la receta y sus ingredientes.',true);return;}
            const id=APP.siguiente('receta','id_receta');
            APP.datos.receta.push({id_receta:id,nombre:nombre,tamano_porcion:tamano,unidad_porcion:'g',rendimiento_porcentaje:rendimiento});
            ingredientes.forEach(ing=>{
                const existe=APP.datos.receta_ingrediente.find(ri=>ri.id_receta===id&&ri.id_insumo===ing.id_insumo);
                if(existe)existe.cantidad_neta+=ing.cantidad_neta;
                else APP.datos.receta_ingrediente.push({id_receta:id,id_insumo:ing.id_insumo,cantidad_neta:ing.cantidad_neta});
            });
            document.getElementById('formReceta').reset();
            document.getElementById('contenedorIngredientesReceta').innerHTML='';
            this.agregarFilaIngrediente();
            APP.guardar();APP.aviso('Receta registrada. Podés utilizarla en un menú.');
        });
        document.getElementById('formMenu').addEventListener('submit',evento=>{
            evento.preventDefault();const nombre=document.getElementById('nombreMenu').value.trim();
            const descripcion=document.getElementById('descripcionMenu').value.trim();
            const recetasSel=[...document.querySelectorAll('#contenedorRecetasMenu input[type="checkbox"]:checked')].map(cb=>Number(cb.value));
            if(!nombre||!descripcion||!recetasSel.length){APP.aviso('Completá los datos válidos del menú y seleccioná al menos una receta.',true);return;}
            const id=APP.siguiente('menu','id_menu');
            APP.datos.menu.push({id_menu:id,nombre:nombre,descripcion:descripcion});
            recetasSel.forEach(idRec=>APP.datos.menu_receta.push({id_menu:id,id_receta:idRec}));
            document.getElementById('formMenu').reset();APP.guardar();APP.aviso('Menú agregado al catálogo.');
        });
    },
    mostrar:function(){
        document.querySelectorAll('#contenedorIngredientesReceta .ing-sel').forEach(sel=>APP.opciones(sel,'insumo','id_insumo','nombre'));
        document.getElementById('contenedorRecetasMenu').innerHTML=APP.datos.receta.map(r=>`<label style="display:flex;align-items:center;gap:6px;font-weight:normal;margin-bottom:5px;"><input type="checkbox" value="${r.id_receta}" style="width:auto;"><span>${APP.seguro(r.nombre)}</span></label>`).join('');
        document.getElementById('listaMenus').innerHTML=APP.datos.menu.map(menu=>{
            const recetas=APP.datos.menu_receta.filter(r=>r.id_menu==menu.id_menu).map(r=>APP.nombre('receta','id_receta',r.id_receta));
            return `<p><strong>${APP.seguro(menu.nombre)}</strong> — ${APP.seguro(menu.descripcion)}<br><small>Recetas: ${recetas.map(APP.seguro).join(', ')}</small></p>`;
        }).join('<hr class="separador">');
        document.getElementById('tablaRecetas').innerHTML=APP.datos.receta.map(receta=>{
            const ing=APP.datos.receta_ingrediente.filter(x=>x.id_receta==receta.id_receta).map(x=>{
                const insumo=APP.buscar('insumo','id_insumo',x.id_insumo);
                const unidad=insumo?APP.buscar('unidad','id_unidad',insumo.id_unidad):null;
                return `${APP.seguro(insumo?.nombre||'Desconocido')}: ${APP.numero(x.cantidad_neta)} ${APP.seguro(unidad?.abreviatura||'')}`;
            });
            return `<tr><td>${APP.seguro(receta.nombre)}</td><td>${APP.numero(receta.tamano_porcion)}</td><td>${APP.numero(receta.rendimiento_porcentaje)}%</td><td>${ing.join('<br>')}</td></tr>`;
        }).join('');
    }
});
