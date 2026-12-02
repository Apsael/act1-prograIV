(() => {
    'use strict';

    const formatoNumero = new Intl.NumberFormat('es-BO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const formatearMoneda = (valor) => {
        const numero = Number.isFinite(valor) ? valor : 0;
        return 'Bs ' + formatoNumero.format(numero);
    };

    const aNumero = (valor) => {
        const numero = parseFloat(String(valor ?? '').replace(',', '.'));
        return Number.isFinite(numero) ? numero : 0;
    };

    const redondear = (valor) => Math.round(valor * 100) / 100;

    const iniciarIconos = () => {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    };

    const iniciarToasts = () => {
        document.querySelectorAll('[data-toast]').forEach((toast) => {
            let cerrado = false;

            const cerrar = () => {
                if (cerrado) {
                    return;
                }

                cerrado = true;
                toast.classList.add('toast--saliendo');
                window.setTimeout(() => toast.remove(), 220);
            };

            toast.querySelector('[data-cerrar-toast]')?.addEventListener('click', cerrar);
            window.setTimeout(cerrar, 6000);
        });
    };

    const iniciarAutofiltro = () => {
        document.querySelectorAll('[data-autofiltrar]').forEach((selector) => {
            selector.addEventListener('change', () => {
                const formulario = selector.closest('form');

                if (!formulario) {
                    return;
                }

                if (typeof formulario.requestSubmit === 'function') {
                    formulario.requestSubmit();
                } else {
                    formulario.submit();
                }
            });
        });
    };

    const iniciarFormulario = () => {
        const formulario = document.getElementById('formulario-venta');

        if (!formulario) {
            return;
        }

        const contenedor = formulario.querySelector('[data-items]');
        const subtotalResumen = formulario.querySelector('[data-subtotal-resumen]');
        const ivaResumen = formulario.querySelector('[data-iva]');
        const totalResumen = formulario.querySelector('[data-total]');
        const descuento = formulario.querySelector('[data-descuento]');
        const errorDescuento = formulario.querySelector('[data-error-descuento]');
        const observaciones = formulario.querySelector('[data-observaciones]');
        const contadorObservaciones = formulario.querySelector('[data-contador-observaciones]');

        if (!contenedor || !subtotalResumen || !ivaResumen || !totalResumen || !descuento) {
            return;
        }

        const filas = () => Array.from(contenedor.querySelectorAll('[data-item]'));

        const reindexar = () => {
            filas().forEach((fila, indice) => {
                fila.querySelectorAll('[data-producto], [data-cantidad]').forEach((campo) => {
                    if (campo.name) {
                        campo.name = campo.name.replace(/items\[\d+\]/, `items[${indice}]`);
                    }

                    if (campo.id) {
                        campo.id = campo.id.replace(/item-\d+-/, `item-${indice}-`);
                    }
                });

                fila.querySelectorAll('label[for]').forEach((etiqueta) => {
                    etiqueta.htmlFor = etiqueta.htmlFor.replace(/item-\d+-/, `item-${indice}-`);
                });

                fila.querySelectorAll('[aria-label*="línea"]').forEach((elemento) => {
                    elemento.setAttribute(
                        'aria-label',
                        elemento.getAttribute('aria-label').replace(/línea \d+/, `línea ${indice + 1}`)
                    );
                });
            });
        };

        const actualizarBotonesEliminar = () => {
            const totalFilas = filas().length;

            filas().forEach((fila) => {
                const boton = fila.querySelector('[data-eliminar-item]');

                if (boton) {
                    boton.hidden = totalFilas === 1;
                }
            });
        };

        const calcularFila = (fila) => {
            const selector = fila.querySelector('[data-producto]');
            const cantidadInput = fila.querySelector('[data-cantidad]');
            const precioTexto = fila.querySelector('[data-precio-texto]');
            const subtotalTexto = fila.querySelector('[data-subtotal-texto]');
            const stockTexto = fila.querySelector('[data-stock-texto]');

            if (!selector || !cantidadInput || !precioTexto || !subtotalTexto || !stockTexto) {
                return 0;
            }

            const opcion = selector.selectedOptions[0];
            const tieneProducto = Boolean(opcion && opcion.value !== '');
            const precio = tieneProducto ? aNumero(opcion.dataset.precio) : 0;
            const stock = tieneProducto ? parseInt(opcion.dataset.stock || '0', 10) : 0;
            const cantidad = Math.max(1, parseInt(cantidadInput.value || '1', 10) || 1);
            const subtotal = redondear(precio * cantidad);

            precioTexto.textContent = formatearMoneda(precio);
            subtotalTexto.textContent = formatearMoneda(subtotal);

            if (tieneProducto) {
                stockTexto.textContent = `Stock disponible: ${stock}`;
                cantidadInput.max = String(stock);

                if (cantidad > stock) {
                    cantidadInput.setCustomValidity(`Solo hay ${stock} unidades disponibles de este producto.`);
                } else {
                    cantidadInput.setCustomValidity('');
                }
            } else {
                stockTexto.textContent = 'Stock disponible: —';
                cantidadInput.removeAttribute('max');
                cantidadInput.setCustomValidity('');
            }

            return subtotal;
        };

        const calcularResumen = () => {
            let subtotal = 0;

            filas().forEach((fila) => {
                subtotal += calcularFila(fila);
            });

            subtotal = redondear(subtotal);

            const valorDescuento = Math.max(0, aNumero(descuento.value));
            const descuentoExcedido = valorDescuento > subtotal;
            const total = redondear(Math.max(0, subtotal - valorDescuento));
            const iva = redondear(total - total / 1.13);

            subtotalResumen.textContent = formatearMoneda(subtotal);
            ivaResumen.textContent = formatearMoneda(iva);
            totalResumen.textContent = formatearMoneda(total);

            if (errorDescuento) {
                errorDescuento.hidden = !descuentoExcedido;
            }

            if (descuentoExcedido) {
                descuento.setCustomValidity('El descuento no puede superar el subtotal de la venta.');
            } else {
                descuento.setCustomValidity('');
            }

            return { subtotal, total, descuento: valorDescuento };
        };

        const agregarFila = () => {
            const filaBase = filas()[0];

            if (!filaBase) {
                return;
            }

            const clon = filaBase.cloneNode(true);

            clon.querySelectorAll('[data-producto]').forEach((selector) => {
                selector.value = '';
                selector.setCustomValidity('');
            });

            clon.querySelectorAll('[data-cantidad]').forEach((campo) => {
                campo.value = '1';
                campo.removeAttribute('max');
                campo.setCustomValidity('');
            });

            const precio = clon.querySelector('[data-precio-texto]');
            const subtotal = clon.querySelector('[data-subtotal-texto]');
            const stock = clon.querySelector('[data-stock-texto]');

            if (precio) {
                precio.textContent = formatearMoneda(0);
            }

            if (subtotal) {
                subtotal.textContent = formatearMoneda(0);
            }

            if (stock) {
                stock.textContent = 'Stock disponible: —';
            }

            contenedor.appendChild(clon);
            reindexar();
            actualizarBotonesEliminar();
            calcularResumen();
            iniciarIconos();
            clon.querySelector('[data-producto]')?.focus();
        };

        contenedor.addEventListener('change', (evento) => {
            const objetivo = evento.target;

            if (objetivo.matches('[data-producto]')) {
                objetivo.setCustomValidity('');
                calcularResumen();
            }
        });

        contenedor.addEventListener('input', (evento) => {
            const objetivo = evento.target;

            if (objetivo.matches('[data-cantidad]')) {
                objetivo.setCustomValidity('');
                calcularResumen();
            }
        });

        contenedor.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-eliminar-item]');

            if (!boton) {
                return;
            }

            evento.preventDefault();
            const fila = boton.closest('[data-item]');

            if (!fila || filas().length === 1) {
                return;
            }

            fila.remove();
            reindexar();
            actualizarBotonesEliminar();
            calcularResumen();
        });

        formulario.querySelector('[data-agregar-item]')?.addEventListener('click', agregarFila);
        descuento.addEventListener('input', calcularResumen);

        if (observaciones && contadorObservaciones) {
            const actualizarContador = () => {
                contadorObservaciones.textContent = String(observaciones.value.length);
            };

            observaciones.addEventListener('input', actualizarContador);
            actualizarContador();
        }

        formulario.addEventListener('submit', (evento) => {
            const filasConProducto = filas().filter((fila) => {
                const selector = fila.querySelector('[data-producto]');
                return selector && selector.value !== '';
            });

            if (filasConProducto.length === 0) {
                evento.preventDefault();
                const primerSelector = filas()[0]?.querySelector('[data-producto]');

                if (primerSelector) {
                    primerSelector.setCustomValidity('Selecciona al menos un producto para la venta.');
                    primerSelector.reportValidity();
                    primerSelector.addEventListener(
                        'change',
                        () => primerSelector.setCustomValidity(''),
                        { once: true }
                    );
                }

                return;
            }

            calcularResumen();

            if (!formulario.checkValidity()) {
                evento.preventDefault();
                formulario.reportValidity();
                return;
            }

            const botonGuardar = formulario.querySelector('[data-boton-guardar]');

            if (botonGuardar) {
                botonGuardar.disabled = true;
                botonGuardar.textContent = 'Guardando venta…';
            }
        });

        reindexar();
        actualizarBotonesEliminar();
        calcularResumen();
    };

    const iniciarModales = () => {
        document.querySelectorAll('[data-abrir-modal]').forEach((boton) => {
            const modal = document.getElementById(boton.dataset.abrirModal);

            if (!modal || typeof modal.showModal !== 'function') {
                return;
            }

            boton.addEventListener('click', () => modal.showModal());
        });

        document.querySelectorAll('.modal').forEach((modal) => {
            modal.querySelectorAll('[data-cerrar-modal]').forEach((boton) => {
                boton.addEventListener('click', () => modal.close());
            });

            modal.addEventListener('click', (evento) => {
                if (evento.target === modal) {
                    modal.close();
                }
            });
        });
    };

    const iniciarImpresion = () => {
        document.querySelectorAll('[data-imprimir]').forEach((boton) => {
            boton.addEventListener('click', () => window.print());
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        iniciarIconos();
        iniciarToasts();
        iniciarAutofiltro();
        iniciarFormulario();
        iniciarModales();
        iniciarImpresion();
    });
})();
