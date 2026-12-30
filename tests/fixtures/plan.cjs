module.exports = async (page,count=3)=>{
    await page.fill('#brief [name=name]','Que te encuentren');
    await page.fill('#brief [name=objective]','Dar a conocer la marca');
    await page.fill('#brief [name=starts]','2027-02-01');
    await page.fill('#brief [name=ends]','2027-02-28');
    await page.fill('#brief [name=instructions]','Sin precios');
    await page.click('#brief button.primary');
    await page.fill('#brief [name=count]',String(count));
    await page.selectOption('#brief [name=variants]','2');
    await page.click('#brief details > summary:first-child');
    await page.selectOption('#brief [name=provider]','gemini');
    await page.click('#brief button.primary');
    await page.waitForSelector('.tile');
};
