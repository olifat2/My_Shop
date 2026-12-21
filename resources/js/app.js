const productFormConfig = window.myShopProductForm;

if (productFormConfig) {
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('product-creation-form');
        const categorySelect = document.getElementById('store_category_id');
        const categoryHelp = document.getElementById('category-help');
        const productAttributes = document.getElementById('product-attributes');
        const variantsContainer = document.getElementById('variants-container');
        const addVariantButton = document.getElementById('add-variant');
        const formStatus = document.getElementById('form-status');

        if (!form || !categorySelect || !productAttributes || !variantsContainer) return;

        const oldInput = productFormConfig.oldInput || {};
        const oldVariants = Array.isArray(oldInput.variants)
            ? oldInput.variants.filter(Boolean)
            : (oldInput.variants && typeof oldInput.variants === 'object' ? Object.values(oldInput.variants) : []);
        const variantsToRestore = oldVariants.length
            ? oldVariants
            : [{ sku: '', label: '', price: '', attributes: {}, is_default: true }];

        let categorySchema = null;
        let nextVariantIndex = 0;
        let variantValues = [];
        let isInitialLoad = true;

        const element = (tag, className, text) => {
            const node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined && text !== null) node.textContent = String(text);
            return node;
        };

        const fieldLabel = (text, requiredForActivation = false, forId = null) => {
            const wrapper = element(forId ? 'label' : 'div', 'mb-2 flex flex-wrap items-center gap-2');
            if (forId) wrapper.htmlFor = forId;
            wrapper.append(element('span', 'text-sm font-semibold text-slate-700', text));
            if (requiredForActivation) {
                wrapper.append(element('span', 'rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-800', 'Requis à l’activation'));
            }
            return wrapper;
        };

        const inputClasses = 'min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base outline-none transition focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100';

        function appendAttributeField(container, attribute, scope, variantIndex = null, initialValue = null) {
            const code = attribute.code;
            const name = scope === 'product'
                ? `attributes[${code}]`
                : `variants[${variantIndex}][attributes][${code}]`;
            const id = `attr-${scope}-${variantIndex === null ? 'product' : variantIndex}-${code}`;
            const wrapper = element('div', 'min-w-0');

            let control;
            const options = Array.isArray(attribute.options) ? attribute.options : [];

            if (attribute.data_type === 'single_select') {
                control = element('select', inputClasses);
                control.append(new Option('Choisir…', ''));
                options.forEach(option => control.append(new Option(option.label, option.value)));
                control.value = initialValue ?? '';
            } else if (attribute.data_type === 'multi_select') {
                control = element('div', 'grid grid-cols-1 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-2');
                const selected = Array.isArray(initialValue) ? initialValue : [];
                options.forEach((option, optionIndex) => {
                    const label = element('label', 'flex min-h-10 items-center gap-3 rounded-lg px-2 py-1 text-sm text-slate-700');
                    const checkbox = element('input', 'h-5 w-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500');
                    checkbox.type = 'checkbox';
                    checkbox.name = `${name}[]`;
                    checkbox.value = option.value;
                    checkbox.checked = selected.includes(option.value);
                    checkbox.id = `${id}-${optionIndex}`;
                    label.append(checkbox, element('span', '', option.label));
                    control.append(label);
                });
            } else if (attribute.data_type === 'boolean') {
                control = element('select', inputClasses);
                control.append(new Option('Choisir…', ''), new Option('Oui', '1'), new Option('Non', '0'));
                control.value = initialValue === true ? '1' : initialValue === false ? '0' : (initialValue ?? '');
            } else if (attribute.data_type === 'text') {
                control = element('textarea', `${inputClasses} py-2.5`);
                control.rows = 2;
                control.value = initialValue ?? '';
            } else {
                control = element('input', inputClasses);
                control.type = 'number';
                control.step = attribute.data_type === 'integer' ? '1' : 'any';
                if (attribute.data_type === 'measurement') control.min = '0.0001';
                control.value = initialValue ?? '';
                if (attribute.data_type === 'measurement' && attribute.unit_code) {
                    control.inputMode = 'decimal';
                }
            }

            if (control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement) {
                control.name = name;
                control.id = id;
                if (attribute.data_type === 'integer' || attribute.data_type === 'decimal' || attribute.data_type === 'measurement') {
                    control.inputMode = 'decimal';
                }
            }

            wrapper.append(fieldLabel(attribute.name, attribute.is_required, control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement ? id : null));
            wrapper.append(control);
            if (attribute.description) wrapper.append(element('p', 'mt-1 text-xs leading-5 text-slate-500', attribute.description));
            if (attribute.data_type === 'measurement' && attribute.unit_code) {
                wrapper.append(element('p', 'mt-1 text-xs text-slate-500', `Unité : ${attribute.unit_code}`));
            }
            container.append(wrapper);
        }

        function renderAttributeGroup(container, attributes, scope, variantIndex = null, initialValues = {}) {
            container.replaceChildren();
            if (!Array.isArray(attributes) || attributes.length === 0) {
                container.append(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Aucune caractéristique supplémentaire pour cette catégorie.'));
                return;
            }
            attributes.forEach(attribute => {
                appendAttributeField(container, attribute, scope, variantIndex, initialValues?.[attribute.code] ?? null);
            });
        }

        function captureVariantValues() {
            variantsContainer.querySelectorAll('[data-variant-index]').forEach(card => {
                const index = Number(card.dataset.variantIndex);
                if (!variantValues[index]) variantValues[index] = {};
                ['sku', 'label', 'price'].forEach(key => {
                    const input = card.querySelector(`[data-field="${key}"]`);
                    if (input) variantValues[index][key] = input.value;
                });
                const attrs = {};
                card.querySelectorAll('[data-attribute-code]').forEach(group => {
                    const code = group.dataset.attributeCode;
                    const checkboxes = group.querySelectorAll('input[type="checkbox"]');
                    if (checkboxes.length) {
                        attrs[code] = Array.from(checkboxes).filter(input => input.checked).map(input => input.value);
                    } else {
                        const input = group.querySelector('input, select, textarea');
                        if (input && input.value !== '') attrs[code] = input.value;
                    }
                });
                variantValues[index].attributes = attrs;
                const defaultInput = card.querySelector('[data-field="is_default"]');
                variantValues[index].is_default = defaultInput?.value === '1';
            });
        }

        function renderVariant(index, values = {}) {
            const card = element('article', 'rounded-2xl border border-slate-200 bg-slate-50/70 p-4');
            card.dataset.variantIndex = String(index);

            const heading = element('div', 'mb-4 flex items-center justify-between gap-3');
            const headingText = element('div');
            headingText.append(element('h3', 'font-bold text-slate-900', `Variante ${index + 1}`));
            headingText.append(element('p', 'mt-0.5 text-xs text-slate-500', 'Prix et référence de cette déclinaison'));
            const remove = element('button', 'min-h-9 rounded-lg px-2 text-sm font-semibold text-red-700 hover:bg-red-50');
            remove.type = 'button';
            remove.textContent = 'Retirer';
            remove.addEventListener('click', () => {
                captureVariantValues();
                card.remove();
                if (variantsContainer.querySelectorAll('[data-variant-index]').length === 0) {
                    variantValues = [];
                    addVariant();
                }
                refreshVariantHeadings();
                ensureDefaultVariant();
            });
            heading.append(headingText, remove);
            card.append(heading);

            const grid = element('div', 'grid grid-cols-1 gap-4 sm:grid-cols-2');
            const skuWrap = element('div');
            skuWrap.append(fieldLabel('Référence / SKU (facultatif)'));
            const sku = element('input', inputClasses);
            sku.type = 'text'; sku.maxLength = 100; sku.name = `variants[${index}][sku]`; sku.value = values.sku ?? ''; sku.dataset.field = 'sku'; sku.placeholder = 'Ex. REF-001';
            skuWrap.append(sku);
            const labelWrap = element('div');
            labelWrap.append(fieldLabel('Nom de la variante (facultatif)'));
            const label = element('input', inputClasses);
            label.type = 'text'; label.maxLength = 150; label.name = `variants[${index}][label]`; label.value = values.label ?? ''; label.dataset.field = 'label'; label.placeholder = 'Ex. Grand format';
            labelWrap.append(label);
            grid.append(skuWrap, labelWrap);
            card.append(grid);

            const priceWrap = element('div', 'mt-4');
            priceWrap.append(fieldLabel(`Prix de vente (${productFormConfig.currencyCode})`));
            const price = element('input', inputClasses);
            price.type = 'number'; price.min = '0.01'; price.step = productFormConfig.currencyCode === 'XOF' ? '1' : '0.01'; price.inputMode = 'decimal'; price.required = true; price.name = `variants[${index}][price]`; price.value = values.price ?? ''; price.dataset.field = 'price'; price.placeholder = 'Ex. 2500';
            priceWrap.append(price);
            card.append(priceWrap);

            const defaultRow = element('label', 'mt-4 flex min-h-10 items-center gap-3 text-sm font-medium text-slate-700');
            const defaultRadio = element('input', 'h-5 w-5 border-slate-300 text-indigo-600 focus:ring-indigo-500');
            defaultRadio.type = 'radio'; defaultRadio.name = 'default_variant_choice'; defaultRadio.value = String(index);
            defaultRadio.checked = values.is_default === true || values.is_default === 1 || values.is_default === '1';
            defaultRadio.addEventListener('change', syncDefaultVariant);
            const defaultHidden = element('input');
            defaultHidden.type = 'hidden'; defaultHidden.name = `variants[${index}][is_default]`; defaultHidden.value = defaultRadio.checked ? '1' : '0'; defaultHidden.dataset.field = 'is_default';
            defaultRow.append(defaultRadio, element('span', '', 'Variante principale'));
            card.append(defaultRow, defaultHidden);

            const attrWrap = element('div', 'mt-5 border-t border-slate-200 pt-4');
            attrWrap.append(element('h4', 'mb-3 text-sm font-bold text-slate-800', 'Caractéristiques de la variante'));
            const attrContainer = element('div', 'space-y-4');
            attrContainer.dataset.variantAttributes = 'true';
            renderAttributeGroup(attrContainer, categorySchema?.attributes?.variant || [], 'variant', index, values.attributes || {});
            (categorySchema?.attributes?.variant || []).forEach(attribute => {
                const field = Array.from(attrContainer.children).find(child => child.querySelector(`[name^="variants[${index}][attributes][${attribute.code}]"]`));
                if (field) field.dataset.attributeCode = attribute.code;
            });
            attrWrap.append(attrContainer);
            card.append(attrWrap);

            variantsContainer.append(card);
            variantValues[index] = { ...values };
        }

        function syncDefaultVariant() {
            const selected = variantsContainer.querySelector('input[name="default_variant_choice"]:checked');
            const selectedIndex = selected ? selected.value : null;
            variantsContainer.querySelectorAll('[data-variant-index]').forEach(card => {
                const input = card.querySelector('[data-field="is_default"]');
                input.value = card.dataset.variantIndex === selectedIndex ? '1' : '0';
            });
            captureVariantValues();
        }

        function ensureDefaultVariant() {
            const selected = variantsContainer.querySelector('input[name="default_variant_choice"]:checked');
            if (!selected) {
                const first = variantsContainer.querySelector('input[name="default_variant_choice"]');
                if (first) first.checked = true;
            }
            syncDefaultVariant();
        }

        function refreshVariantHeadings() {
            variantsContainer.querySelectorAll('[data-variant-index]').forEach((card, position) => {
                const title = card.querySelector('h3');
                if (title) title.textContent = `Variante ${position + 1}`;
                const remove = card.querySelector('button');
                if (remove) remove.disabled = variantsContainer.querySelectorAll('[data-variant-index]').length <= 1;
            });
        }

        function addVariant(values = null) {
            captureVariantValues();
            const index = nextVariantIndex++;
            const initial = values || { sku: '', label: '', price: '', attributes: {}, is_default: variantsContainer.querySelectorAll('[data-variant-index]').length === 0 };
            renderVariant(index, initial);
            refreshVariantHeadings();
            ensureDefaultVariant();
        }

        async function loadSchema(categoryId, restoreValues = false) {
            captureVariantValues();
            const existingVariants = variantValues.map(variant => ({
                sku: variant.sku ?? '',
                label: variant.label ?? '',
                price: variant.price ?? '',
                is_default: variant.is_default === true || variant.is_default === 1 || variant.is_default === '1',
                attributes: {},
            }));
            categorySchema = null;
            productAttributes.replaceChildren(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Chargement des caractéristiques…'));
            variantsContainer.replaceChildren(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Chargement des variantes…'));
            addVariantButton.disabled = true;
            formStatus.textContent = '';

            try {
                const url = productFormConfig.schemaUrlTemplate.replace('__CATEGORY__', encodeURIComponent(categoryId));
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Impossible de charger les caractéristiques.');

                categorySchema = result.data;
                renderAttributeGroup(productAttributes, categorySchema.attributes.product, 'product', null, restoreValues ? oldInput.attributes : {});
                const initialVariants = restoreValues
                    ? variantsToRestore
                    : (existingVariants.length ? existingVariants : [{ sku: '', label: '', price: '', attributes: {}, is_default: true }]);
                variantValues = [];
                nextVariantIndex = 0;
                initialVariants.forEach(variant => addVariant(variant));
                addVariantButton.disabled = false;
                categoryHelp.textContent = `Catégorie sélectionnée : ${categorySchema.category.name}. Les caractéristiques proposées proviennent du référentiel de cette catégorie.`;
            } catch (error) {
                categorySchema = null;
                productAttributes.replaceChildren(element('p', 'rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700', error.message));
                variantsContainer.replaceChildren(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Sélectionnez une catégorie valide pour continuer.'));
                categoryHelp.textContent = 'Les caractéristiques n’ont pas pu être chargées.';
            }
        }

        async function loadCategories() {
            categorySelect.disabled = true;
            try {
                const response = await fetch(productFormConfig.categoriesUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Impossible de charger les catégories.');
                categorySelect.replaceChildren(new Option('Choisir une catégorie…', ''));
                result.data.forEach(category => categorySelect.append(new Option(category.name, String(category.id))));
                categorySelect.disabled = false;

                if (result.data.length === 0) {
                    categorySelect.disabled = true;
                    categorySelect.replaceChildren(new Option('Aucune catégorie disponible', ''));
                    categoryHelp.textContent = 'Votre boutique ne possède aucune catégorie active et sélectionnable. Contactez l’administration MyShop.';
                    productAttributes.replaceChildren(element('p', 'rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800', 'Aucune catégorie disponible pour créer un produit.'));
                    variantsContainer.replaceChildren();
                    addVariantButton.disabled = true;
                    return;
                }

                const previousCategory = oldInput.store_category_id ? String(oldInput.store_category_id) : '';
                if (previousCategory && result.data.some(category => String(category.id) === previousCategory)) {
                    categorySelect.value = previousCategory;
                    await loadSchema(previousCategory, true);
                } else {
                    productAttributes.replaceChildren(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Sélectionnez une catégorie pour afficher ses caractéristiques.'));
                    variantsContainer.replaceChildren(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Les champs de variante apparaîtront après le choix d’une catégorie.'));
                    addVariantButton.disabled = true;
                }
            } catch (error) {
                categorySelect.replaceChildren(new Option('Erreur de chargement', ''));
                categorySelect.disabled = true;
                categoryHelp.textContent = error.message;
            }
        }

        categorySelect.addEventListener('change', async event => {
            const categoryId = event.target.value;
            if (!categoryId) {
                categorySchema = null;
                productAttributes.replaceChildren(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Sélectionnez une catégorie pour afficher ses caractéristiques.'));
                variantsContainer.replaceChildren(element('p', 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500', 'Les champs de variante apparaîtront après le choix d’une catégorie.'));
                addVariantButton.disabled = true;
                categoryHelp.textContent = 'Choisissez la catégorie qui correspond le mieux au produit.';
                return;
            }
            await loadSchema(categoryId, false);
        });

        addVariantButton.addEventListener('click', () => addVariant());

        form.addEventListener('submit', event => {
            captureVariantValues();
            if (!categorySchema) {
                event.preventDefault();
                formStatus.textContent = 'Veuillez sélectionner une catégorie valide.';
                categorySelect.focus();
            }
        });

        loadCategories();
    });
}
