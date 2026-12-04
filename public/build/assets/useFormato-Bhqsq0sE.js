function n(e,r=2){return Number(e).toFixed(r).replace(/(\d)(?=(\d{3})+(?!\d))/g,"$1,")}const t=(e,r)=>e.length>r?e.slice(0,r)+"...":e;export{t as l,n as u};
