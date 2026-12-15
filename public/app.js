window.checkSurvey = form => {
    let valid = true
    for (const section of form.querySelectorAll('[data-required]')) {
        const selected = section.querySelectorAll('input:checked')
        const text = section.querySelector('textarea')
        const count = text ? Number(!!text.value.trim()) : selected.length
        if ((count || section.dataset.required==='1') && (count < +section.dataset.min || count > +section.dataset.max)) valid=false
        const other = section.querySelector('[data-other]')
        if (other) {
            other.hidden = other.disabled = !Array.from(selected).some(el => el.value===other.dataset.other)
            if (!other.disabled && !other.value.trim()) valid=false
        }
    }
    return valid
}
const eye = document.querySelector('#eye')
eye?.addEventListener('click', () => {
    const field = eye.previousElementSibling
    const visible = field.type === 'password'
    field.type = visible ? 'text' : 'password'
    eye.setAttribute('aria-pressed', String(visible))
})

const survey = document.querySelector('form.public')
if (survey) {
    const update = () => survey.querySelector('button.primary').disabled = !checkSurvey(survey)
    survey.addEventListener('input', update)
    window.addEventListener('pageshow', update)
    update()
}

const list = document.querySelector('#questions')
if (list) setupBuilder(list)

function setupBuilder(list) {
    const draft = list.dataset.draft === '1'
    const errors = JSON.parse(list.dataset.errors)
    const rows = JSON.parse(list.dataset.rows)
    const clone = id => document.getElementById(id).content.firstElementChild.cloneNode(true)
    const option = (other=false) => ({text:other?'Другое':'',is_other:Number(other)})
    const blank = () => ({type:'single',required:1,options:[option(),option()]})
    if (!rows.length) rows.push(blank())
    document.querySelector('#add-question')?.addEventListener('click', () => {
        rows.push(blank())
        render()
        list.lastElementChild.querySelector('[data-field=text]').focus()
    })

    function error(target, key) {
        if (!errors[key]) return
        const label = document.createElement('p')
        label.className = 'field-error'
        label.textContent = errors[key][0]
        target.after(label)
    }

    function bind(root, row, prefix, path) {
        for (const input of root.querySelectorAll('[data-field]')) {
            const key = input.dataset.field
            const checkbox = input.type === 'checkbox'
            const name = prefix+'['+key+']'
            if (checkbox) input.checked = !!Number(row[key] ?? 1)
            else input.value = row[key] ?? ''
            let field = input
            if (checkbox || input.disabled) {
                field = document.createElement('input')
                field.type = 'hidden'
                field.value = checkbox ? Number(input.checked) : input.value
                input.after(field)
            }
            field.name = name
            input.addEventListener('input', () => {
                row[key] = checkbox ? Number(input.checked) : input.value
                if (checkbox) field.value = row[key]
            })
            error(input, path+'.'+key)
        }
    }

    function render() {
        list.replaceChildren()
        rows.forEach((q,i) => {
            const section = clone('question')
            const prefix = 'questions['+i+']'
            const path = 'questions.'+i
            section.querySelector('small').textContent = 'Вопрос '+(i+1)
            for (const group of section.querySelectorAll('[data-types]')) {
                if (!group.dataset.types.split(' ').includes(q.type)) group.remove()
            }
            q.options ??= []
            q.scale_max ??= 5
            q.min_choices ??= 1
            q.max_choices ??= 2
            bind(section,q,prefix,path)
            section.querySelector('select').onchange = event => {
                q.type = event.target.value
                if (!q.options.length) q.options = [option(),option()]
                render()
            }
            function action(key,handler,disabled=false) {
                const button = section.querySelector('[data-action="'+key+'"]')
                if (!button) return
                button.disabled = disabled
                button.onclick = () => {handler(); render()}
            }
            const move = step => rows.splice(i+step,0,...rows.splice(i,1))
            action('up',()=>move(-1),i===0)
            action('down',()=>move(1),i===rows.length-1)
            action('remove',()=>rows.splice(i,1),rows.length===1)
            const options = section.querySelector('.options')
            if (options) {
                error(options,path+'.options')
                action('add',()=>q.options.push(option()),q.options.length>=6)
                action('other',()=>q.options.push(option(true)),q.options.length>=6 || q.options.some(o=>Number(o.is_other)))
                q.options.forEach((o,j) => {
                    const el = clone('option')
                    o.is_other = Number(o.is_other || 0)
                    bind(el,o,prefix+'[options]['+j+']',path+'.options.'+j)
                    const input = el.querySelector('[data-field=text]')
                    input.readOnly = !!o.is_other
                    input.placeholder = 'Вариант '+(j+1)
                    if (draft) el.querySelector('button').onclick = () => {q.options.splice(j,1); render()}
                    options.append(el)
                })
            }
            list.append(section)
        })
    }
    render()
}
