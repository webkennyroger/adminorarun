@props(['label' => null, 'height' => 'h-48', 'name' => null, 'value' => '', 'id' => null])

@php
    $wireModel = $attributes->whereStartsWith('wire:model')->first();
@endphp

<div wire:ignore x-data="{
        content: @if($wireModel) @entangle($attributes->wire('model')) @else {{ json_encode($value) }} @endif,
        quill: null,
        init() {
            const editor = this.$refs.editor;
            
            this.quill = new Quill(editor, {
                theme: 'snow',
                placeholder: '{{ addslashes($attributes->get('placeholder', 'Digite aqui...')) }}',
                 modules: {
                    toolbar: [
                        ['bold', 'italic', 'underline', 'strike'],
                        ['blockquote', 'code-block'],
                        [{ 'header': 1 }, { 'header': 2 }],
                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                        [{ 'indent': '-1'}, { 'indent': '+1' }],
                        [{ 'direction': 'rtl' }],
                        [{ 'size': ['small', false, 'large', 'huge'] }],
                        [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                        [{ 'color': [] }, { 'background': [] }],
                        [{ 'font': [] }],
                        [{ 'align': [] }],
                        ['clean']
                    ]
                }
            });

            if (this.content) {
                this.quill.root.innerHTML = this.content;
            }

            this.quill.on('text-change', () => {
                this.content = this.quill.root.innerHTML;
                if (this.$refs.hiddenInput) {
                    this.$refs.hiddenInput.value = this.content;
                    this.$refs.hiddenInput.dispatchEvent(new Event('input'));
                }
            });

            this.$watch('content', (value) => {
                if (value !== this.quill.root.innerHTML) {
                    this.quill.root.innerHTML = value || '';
                }
            });

            if (this.$refs.hiddenInput) {
                const input = this.$refs.hiddenInput;
                const descriptor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
                const self = this;
                
                Object.defineProperty(input, 'value', {
                    get: function() { 
                        return descriptor.get.call(this); 
                    },
                    set: function(val) {
                        descriptor.set.call(this, val);
                        if (self.quill && val !== self.quill.root.innerHTML) {
                            self.content = val;
                            self.quill.root.innerHTML = val || '';
                        }
                    }
                });
            }
        }
    }" class="w-full" {{ $attributes->whereDoesntStartWith(['wire:model', 'class', 'id']) }}>

    @if($label)
        <label class="label-caps mb-1.5 block text-(--text-secondary)">
            {{ $label }}
        </label>
    @endif

    <div
        class="relative overflow-hidden border border-(--border-input) bg-(--bg-input)">
        <div x-ref="editor" class="{{ $height }} text-(--text-primary)" style="font-family: inherit;"></div>
    </div>

    @if($name)
        <input type="hidden" name="{{ $name }}" x-ref="hiddenInput" value="{{ $value }}" @if($id) id="{{ $id }}" @endif>
    @endif

    <style>
        .ql-toolbar.ql-snow {
            border-width: 0 0 1px 0;
            border-color: var(--border-color);
            background-color: var(--bg-elevated);
            font-family: inherit;
        }

        .ql-container.ql-snow {
            border: 0;
            background-color: transparent;
            font-family: inherit;
            font-size: 0.8125rem;
            color: var(--text-primary);
        }

        .ql-snow .ql-stroke {
            stroke: var(--text-secondary);
        }

        .ql-snow .ql-fill {
            fill: var(--text-secondary);
        }

        .ql-snow .ql-picker {
            color: var(--text-secondary);
        }

        .ql-snow .ql-picker-options {
            background-color: var(--bg-panel);
            border-color: var(--border-strong);
        }

        .ql-snow.ql-toolbar button:hover .ql-stroke,
        .ql-snow.ql-toolbar button.ql-active .ql-stroke {
            stroke: var(--accent-blue);
        }

        .ql-snow.ql-toolbar button:hover .ql-fill,
        .ql-snow.ql-toolbar button.ql-active .ql-fill {
            fill: var(--accent-blue);
        }

        .ql-editor.ql-blank::before {
            color: var(--text-muted);
            font-style: normal;
        }
    </style>
</div>