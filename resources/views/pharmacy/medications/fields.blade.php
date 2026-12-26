                <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-2 xl:grid-cols-3" style="min-width:0">
                @if($tab==='identificacao')
                        @include('pharmacy.medications.field',['name'=>'name','label'=>'Nome principal','value'=>$val('name'),'required'=>true])
                        @include('pharmacy.medications.field',['name'=>'trade_name','label'=>'Nome comercial','value'=>$val('trade_name')])
                        @include('pharmacy.medications.field',['name'=>'code','label'=>'Código interno','value'=>$val('code'),'required'=>true,'max'=>60])
                        @include('pharmacy.medications.field',['name'=>'external_code','label'=>'Código externo','value'=>$val('external_code'),'max'=>80])
                        @include('pharmacy.medications.field',['name'=>'presentation','label'=>'Apresentação','value'=>$val('presentation')])
                        @foreach(['category_id'=>'Categoria','class_id'=>'Classe terapêutica','form_id'=>'Forma farmacêutica','measure_id'=>'Unidade de estoque'] as $field=>$label)
                            @include('pharmacy.medications.field',['name'=>$field,'label'=>$label,'type'=>'catalog','choices'=>$options[$med::ID_REFS[$field]]??[],'value'=>$val($field)])
                        @endforeach
                        @include('pharmacy.medications.field',['name'=>'pack_quantity','label'=>'Quantidade por apresentação','type'=>'number','min'=>0,'value'=>$val('pack_quantity')])

                    @elseif($tab==='configuracoes')
                        @foreach($med::FLAGS as $field=>$label)
                            @include('pharmacy.medications.field',['name'=>$field,'label'=>$label,'type'=>'select','choices'=>[1=>'Sim',0=>'Não'],'value'=>($val($field)===null||$val($field)==='')?null:(int)$val($field),'required'=>true,'conditional'=>$field])
                        @endforeach
                        <div data-med-dependent="controlled" @if(!$editable && (string)$val('controlled')!=='1') hidden style="display:none" @endif class="contents">
                            @include('pharmacy.medications.field',['name'=>'control_class','label'=>'Classificação informada','type'=>'select','choices'=>array_combine($med::CONTROL,$med::CONTROL),'value'=>$val('control_class')])
                            @include('pharmacy.medications.field',['name'=>'control_reference','label'=>'Fonte técnica vigente','value'=>$val('control_reference'),'max'=>500])
                        </div>
                        <div data-med-dependent="high_alert" @if(!$editable && (string)$val('high_alert')!=='1') hidden @endif class="xl:col-span-3 md:col-span-2">@include('pharmacy.medications.field',['name'=>'high_alert_reason','label'=>'Justificativa de alta vigilância','type'=>'textarea','value'=>$val('high_alert_reason'),'max'=>2000])</div>

                    @elseif(in_array($tab,['composicao','fabricantes','associados'],true))
                        <div class="md:col-span-2 xl:col-span-3">
                            @include('pharmacy.medications.repeat',['items'=>$editable&&old('changed.'.$tab)?old('sections.'.$tab.'.items',[]):($record['items']??[])])
                            @if($tab==='associados')<p class="mt-3 text-xs text-slate-500">Vínculos cadastrais entre medicamentos. Materiais, kits e procedimentos serão integrados em etapa própria.</p>@endif
                        </div>

                    @elseif($tab==='prescricao')
                        <?php $p=$record['fields']??[]; ?>
                        @include('pharmacy.medications.field',['name'=>'routes','label'=>'Vias permitidas','type'=>'multi','choices'=>$options['vias-de-administracao']??[],'value'=>$editable&&old('changed.prescricao')?old('sections.prescricao.routes',[]):array_column($record['routes']??[],'reference_id')])
                        @include('pharmacy.medications.field',['name'=>'frequencies','label'=>'Frequências permitidas','type'=>'multi','choices'=>$options['frequencias']??[],'value'=>$editable&&old('changed.prescricao')?old('sections.prescricao.frequencies',[]):array_column($record['frequencies']??[],'reference_id')])
                        @include('pharmacy.medications.field',['name'=>'dose_measure_id','label'=>'Unidade da dose','type'=>'catalog','choices'=>$options['unidades-de-medida']??[],'value'=>$editable?old('sections.prescricao.dose_measure_id',$p['dose_measure_id']??null):($p['dose_measure_id']??null)])
                        @include('pharmacy.medications.field',['name'=>'dose_options','label'=>'Doses selecionáveis (um valor por linha)','type'=>'textarea','placeholder'=>'Informe somente os valores; a unidade é selecionada acima','value'=>$editable?old('sections.prescricao.dose_options',implode("\n",(array)($p['dose_options']??[]))):implode("\n",(array)($p['dose_options']??[])),'max'=>3000])
                        @foreach(['dose_min'=>'Limite mínimo de dose','dose_max'=>'Limite máximo de dose','interval_min'=>'Intervalo mínimo (minutos)','interval_max'=>'Intervalo máximo (minutos)'] as $k=>$label)
                            @include('pharmacy.medications.field',['name'=>$k,'label'=>$label,'type'=>'number','min'=>0,'step'=>str_starts_with($k,'interval')?'1':'0.000001','value'=>$editable?old('sections.'.$tab.'.'.$k,$p[$k]??null):($p[$k]??null)])
                        @endforeach
                        @foreach(['reference_posology'=>'Posologia de referência','instructions'=>'Orientações de administração','technical_reference'=>'Fonte técnica'] as $k=>$label)
                            @include('pharmacy.medications.field',['name'=>$k,'label'=>$label,'type'=>'textarea','value'=>$editable?old('sections.'.$tab.'.'.$k,$p[$k]??null):($p[$k]??null),'max'=>$k==='technical_reference'?1000:3000])
                        @endforeach

                    @elseif($tab==='seguranca')
                        @include('pharmacy.medications.field',['name'=>'review_status','label'=>'Situação da revisão técnica','type'=>'select','choices'=>['pending'=>'Pendente','reviewed'=>'Revisada'],'value'=>$val('review_status'),'required'=>true])
                        @foreach(['interaction_status'=>'Avaliação de interações','contraindication_status'=>'Avaliação de contraindicações'] as $k=>$label)
                            @include('pharmacy.medications.field',['name'=>$k,'label'=>$label,'type'=>'select','choices'=>['not_assessed'=>'Não avaliado','documented'=>'Informação identificada','not_identified'=>'Não identificado na fonte consultada'],'value'=>$val($k)])
                        @endforeach
                        @include('pharmacy.medications.field',['name'=>'alert_level','label'=>'Nível de alerta interno','type'=>'select','choices'=>['info'=>'Informativo','warning'=>'Atenção','high'=>'Prioritário'],'value'=>$val('alert_level')])
                        @foreach(['interactions'=>'Interações registradas','contraindications'=>'Contraindicações registradas','alerts'=>'Alertas técnicos','technical_reference'=>'Fonte técnica'] as $k=>$label)
                            @include('pharmacy.medications.field',['name'=>$k,'label'=>$label,'type'=>'textarea','value'=>$val($k),'max'=>$k==='technical_reference'?1000:5000])
                        @endforeach

                    @elseif($tab==='estoque')
                        @foreach(['minimum'=>'Estoque mínimo','maximum'=>'Estoque máximo','reorder'=>'Ponto de reposição','lead_days'=>'Prazo de reposição (dias)'] as $k=>$label)
                            @include('pharmacy.medications.field',['name'=>$k,'label'=>$label,'type'=>'number','value'=>$val($k),'min'=>0,'required'=>true,'step'=>$k==='lead_days'?'1':'0.000001'])
                        @endforeach
                        @include('pharmacy.medications.field',['name'=>'conservation','label'=>'Conservação','type'=>'select','choices'=>['documented'=>'Conforme referência','temperature_controlled'=>'Temperatura controlada','other'=>'Outra'],'value'=>$val('conservation'),'required'=>true,'conditional'=>'conservation'])
                        <div data-med-dependent="conservation" data-med-match="temperature_controlled" @if(!$editable && $val('conservation')!=='temperature_controlled') hidden style="display:none" @endif class="contents">
                            @include('pharmacy.medications.field',['name'=>'temperature_min','label'=>'Temperatura mínima (°C)','type'=>'number','value'=>$val('temperature_min'),'step'=>'0.001'])
                            @include('pharmacy.medications.field',['name'=>'temperature_max','label'=>'Temperatura máxima (°C)','type'=>'number','value'=>$val('temperature_max'),'step'=>'0.001'])
                        </div>
                        @include('pharmacy.medications.field',['name'=>'notes','label'=>'Referência / orientação de conservação','type'=>'textarea','value'=>$val('notes'),'max'=>2000])

                    @elseif($tab==='fiscal')
                        @foreach(['ncm'=>'NCM','cst'=>'CST','cfop'=>'CFOP'] as $k=>$label)
                            @include('pharmacy.medications.field',['name'=>$k,'label'=>$label,'value'=>$val($k),'max'=>['ncm'=>8,'cst'=>3,'cfop'=>4][$k],'placeholder'=>'Informe o código'])
                        @endforeach
                        @include('pharmacy.medications.field',['name'=>'notes','label'=>'Observações fiscais','type'=>'textarea','value'=>$val('notes'),'max'=>2000])

                @endif
                </div>
