import Alpine from 'alpinejs'
window.Alpine = Alpine
const option = (other=false) => ({text:other?'Другое':'',is_other:other})
const blank = () => ({type:'single',text:'',required:true,options:[option(),option()]})
Alpine.data('builder',(rows,errors)=>({
    rows: rows.length ? rows : [blank()], errors, option,
    add(){this.rows.push(blank())},
    error(i,key){return this.errors['questions.'+i+'.'+key]?.[0] ?? ''},
    change(q,type){
        q.type=type
        q.options=['single','multiple'].includes(type)?[option(),option()]:[]
        q.min_choices=1
        q.max_choices=2
        q.scale_max=5
    },
    move(i,step){
        this.rows.splice(i+step,0,...this.rows.splice(i,1))
        this.errors={}
    },
    init(){
        for(const row of this.rows){
            row.options ??= []
            row.required = !!Number(row.required ?? true)
            for(const item of row.options) item.is_other=!!Number(item.is_other)
        }
    }
}))
Alpine.start()
